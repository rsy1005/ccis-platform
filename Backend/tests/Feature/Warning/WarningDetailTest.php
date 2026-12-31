<?php

namespace Tests\Feature\Warning;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Models\BizTimeline;
use App\Models\PatPatient;
use App\Models\SysAttachment;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/warnings/{id}（接口文档 02 §4.1.3）。
 */
class WarningDetailTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/warnings';

    public function test_detail_returns_patient_timeline_attachments_and_actions(): void
    {
        $patient = PatPatient::factory()->create([
            'patient_no' => 'PAT-001',
            'name' => '张三',
            'gender' => 'MALE',
            'age' => 67,
        ]);

        $warning = WrnWarning::factory()->forPatient($patient->id, null, null, '03')->create([
            'severity' => WarningSeverity::CRITICAL->value,
            'category' => WarningCategory::LAB_CRITICAL->value,
            'status' => WarningStatus::PROCESSING->value,
            'handler_name' => '李四',
            'trigger_metric' => '血钾',
            'trigger_value' => '6.8 mmol/L',
            'threshold' => '>6.0 mmol/L',
            'description' => '血钾超出危急值阈值，需立即处置',
        ]);

        BizTimeline::factory()->create([
            'owner_type' => 'WARNING',
            'owner_id' => $warning->id,
            'action' => 'ACKNOWLEDGE',
            'from_status' => 'PENDING',
            'to_status' => 'PROCESSING',
            'operator_name' => '李四',
            'content' => '已确认，通知值班医生',
            'occurred_at' => now(),
        ]);

        SysAttachment::create([
            'biz_type' => 'WRN_ACTION',
            'biz_id' => $warning->id,
            'url' => 'https://oss.example.com/attachment/lab-report.pdf',
            'uploader_name' => '李四',
            'created_at' => now(),
        ]);

        $response = $this->getJson(self::URI.'/'.$warning->id, $this->adminHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertSame((string) $warning->id, $data['id']);
        $this->assertSame($warning->warning_no, $data['warningNo']);
        $this->assertSame('CRITICAL', $data['severity']);
        $this->assertSame('LAB_CRITICAL', $data['category']);
        $this->assertSame('血钾', $data['triggerMetric']);
        $this->assertSame('6.8 mmol/L', $data['triggerValue']);
        $this->assertSame('>6.0 mmol/L', $data['threshold']);
        $this->assertSame('PROCESSING', $data['status']);
        $this->assertSame('李四', $data['handlerName']);
        $this->assertSame('血钾超出危急值阈值，需立即处置', $data['description']);

        $this->assertSame((string) $patient->id, $data['patient']['patientId']);
        $this->assertSame('PAT-001', $data['patient']['patientNo']);
        $this->assertSame('张三', $data['patient']['name']);
        $this->assertSame('MALE', $data['patient']['gender']);
        $this->assertSame(67, $data['patient']['age']);
        $this->assertSame('03', $data['patient']['bedNo']);

        $this->assertSame(['https://oss.example.com/attachment/lab-report.pdf'], $data['attachmentUrls']);
        $this->assertCount(1, $data['timeline']);
        $this->assertSame('ACKNOWLEDGE', $data['timeline'][0]['action']);
        $this->assertSame('PENDING', $data['timeline'][0]['fromStatus']);
        $this->assertSame('PROCESSING', $data['timeline'][0]['toStatus']);
        $this->assertSame('李四', $data['timeline'][0]['operatorName']);

        $this->assertSame(['PROCESS', 'CLOSE', 'ESCALATE'], $data['actions']);
        $this->assertSame(0, $data['version']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $data['updatedAt']);
    }

    public function test_pending_warning_allows_acknowledge_process_escalate_and_ignore(): void
    {
        $warning = WrnWarning::factory()->create(['status' => WarningStatus::PENDING->value]);

        $response = $this->getJson(self::URI.'/'.$warning->id, $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(
            ['ACKNOWLEDGE', 'PROCESS', 'ESCALATE', 'IGNORE'],
            $response->json('data.actions')
        );
    }

    public function test_handled_warning_has_no_available_actions(): void
    {
        $warning = WrnWarning::factory()->create(['status' => WarningStatus::HANDLED->value]);

        $response = $this->getJson(self::URI.'/'.$warning->id, $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame([], $response->json('data.actions'));
    }

    public function test_missing_warning_returns_not_found(): void
    {
        $response = $this->getJson(self::URI.'/999999', $this->adminHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }

    public function test_non_numeric_id_is_not_routed(): void
    {
        $response = $this->getJson(self::URI.'/abc', $this->adminHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $warning = WrnWarning::factory()->create();

        $this->getJson(self::URI.'/'.$warning->id)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }
}
