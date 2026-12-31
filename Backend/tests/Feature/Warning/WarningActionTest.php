<?php

namespace Tests\Feature\Warning;

use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Models\BizTimeline;
use App\Models\SysAttachment;
use App\Models\User;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * POST /api/v1/warnings/{id}/actions（接口文档 02 §4.1.4）。
 */
class WarningActionTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/warnings';

    public function test_acknowledge_moves_to_processing_and_writes_timeline(): void
    {
        $user = User::factory()->create(['name' => '值班李四']);
        $warning = WrnWarning::factory()->create([
            'status' => WarningStatus::PENDING->value,
            'version' => 0,
        ]);

        $response = $this->postJson(
            self::URI.'/'.$warning->id.'/actions',
            ['action' => 'ACKNOWLEDGE', 'version' => 0, 'content' => '已确认，通知值班医生'],
            $this->authHeadersFor($user)
        );

        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'PROCESSING');
        $response->assertJsonPath('data.version', 1);
        $response->assertJsonPath('data.handlerName', '值班李四');

        $this->assertDatabaseHas('wrn_warning', [
            'id' => $warning->id,
            'status' => 'PROCESSING',
            'handler_id' => $user->id,
            'version' => 1,
        ]);
        $this->assertDatabaseHas('biz_timeline', [
            'owner_type' => 'WARNING',
            'owner_id' => $warning->id,
            'action' => 'ACKNOWLEDGE',
            'from_status' => 'PENDING',
            'to_status' => 'PROCESSING',
            'operator_id' => $user->id,
            'operator_name' => '值班李四',
        ]);
    }

    public function test_version_conflict_returns_409(): void
    {
        $warning = WrnWarning::factory()->create([
            'status' => WarningStatus::PENDING->value,
            'version' => 0,
        ]);

        $response = $this->postJson(
            self::URI.'/'.$warning->id.'/actions',
            ['action' => 'ACKNOWLEDGE', 'version' => 5],
            $this->adminHeaders()
        );

        $response->assertStatus(409);
        $response->assertJsonPath('code', 30008);
        $this->assertSame(0, (int) $warning->fresh()->version);
    }

    public function test_close_from_pending_is_forbidden(): void
    {
        $warning = WrnWarning::factory()->create([
            'status' => WarningStatus::PENDING->value,
            'version' => 0,
        ]);

        $response = $this->postJson(
            self::URI.'/'.$warning->id.'/actions',
            ['action' => 'CLOSE', 'version' => 0],
            $this->adminHeaders()
        );

        $response->assertStatus(409);
        $response->assertJsonPath('code', 40002);
    }

    public function test_close_twice_is_idempotent(): void
    {
        $warning = WrnWarning::factory()->create([
            'status' => WarningStatus::PROCESSING->value,
            'version' => 0,
        ]);
        $headers = $this->adminHeaders();

        $first = $this->postJson(
            self::URI.'/'.$warning->id.'/actions',
            ['action' => 'CLOSE', 'version' => 0, 'content' => '已闭环'],
            $headers
        );
        $first->assertStatus(200);
        $first->assertJsonPath('data.status', 'HANDLED');
        $first->assertJsonPath('data.version', 1);
        $this->assertNotNull($first->json('data.handledAt'));

        $second = $this->postJson(
            self::URI.'/'.$warning->id.'/actions',
            ['action' => 'CLOSE', 'version' => 1],
            $headers
        );
        $second->assertStatus(200);
        $second->assertJsonPath('data.status', 'HANDLED');
        $second->assertJsonPath('data.version', 1);

        $this->assertSame(1, BizTimeline::query()
            ->where('owner_type', 'WARNING')
            ->where('owner_id', $warning->id)
            ->where('action', 'CLOSE')
            ->count());
    }

    public function test_escalate_raises_severity_without_advancing_status(): void
    {
        $warning = WrnWarning::factory()->create([
            'severity' => WarningSeverity::MINOR->value,
            'status' => WarningStatus::PENDING->value,
            'version' => 0,
        ]);

        $response = $this->postJson(
            self::URI.'/'.$warning->id.'/actions',
            ['action' => 'ESCALATE', 'version' => 0, 'content' => '病情加重，升级'],
            $this->adminHeaders()
        );

        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'PENDING');
        $response->assertJsonPath('data.version', 1);
        $this->assertSame('MAJOR', $warning->fresh()->severity?->value);
    }

    public function test_ignore_requires_reason(): void
    {
        $warning = WrnWarning::factory()->create([
            'status' => WarningStatus::PENDING->value,
            'version' => 0,
        ]);

        $response = $this->postJson(
            self::URI.'/'.$warning->id.'/actions',
            ['action' => 'IGNORE', 'version' => 0],
            $this->adminHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
        $response->assertJsonPath('msg', '忽略预警时必须填写原因');
    }

    public function test_attachments_are_registered_and_exposed_by_detail(): void
    {
        $warning = WrnWarning::factory()->create([
            'status' => WarningStatus::PENDING->value,
            'version' => 0,
        ]);
        $headers = $this->adminHeaders();

        $response = $this->postJson(
            self::URI.'/'.$warning->id.'/actions',
            [
                'action' => 'ACKNOWLEDGE',
                'version' => 0,
                'attachmentUrls' => [
                    'https://oss.example.com/a.pdf',
                    'https://oss.example.com/b.png',
                ],
            ],
            $headers
        );

        $response->assertStatus(200);
        $this->assertSame(2, SysAttachment::query()
            ->where('biz_type', 'WRN_ACTION')
            ->where('biz_id', $warning->id)
            ->count());

        $detail = $this->getJson(self::URI.'/'.$warning->id, $headers);
        $detail->assertStatus(200);
        $this->assertSame(
            ['https://oss.example.com/a.pdf', 'https://oss.example.com/b.png'],
            $detail->json('data.attachmentUrls')
        );
    }

    public function test_missing_warning_returns_not_found(): void
    {
        $response = $this->postJson(
            self::URI.'/999999/actions',
            ['action' => 'ACKNOWLEDGE', 'version' => 0],
            $this->adminHeaders()
        );

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $warning = WrnWarning::factory()->create();

        $this->postJson(self::URI.'/'.$warning->id.'/actions', ['action' => 'PROCESS', 'version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }
}
