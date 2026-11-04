<?php

namespace Tests\Feature\Consultation;

use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\Support\FakeRoomClient;
use Tests\TestCase;

/**
 * 4.3.8 取消会诊。
 *
 * 重点：仅未开始可取消、先结束房间再软删、级联软删参与人、
 * 结束房间失败只标记待重试、重复取消幂等、写时间线与审计。
 */
class ConsultationCancelTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    private FakeRoomClient $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->room = new FakeRoomClient;
        $this->app->instance(RoomClientInterface::class, $this->room);
    }

    public function test_未登录取消会诊返回401(): void
    {
        $this->postJson(self::URL.'/1/cancel')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/999999999/cancel')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_待接诊会诊取消成功并软删与会诊室结束(): void
    {
        $fixture = $this->seedCancelable('WAITING');

        $response = $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string) $fixture['consultation']->id)
            ->assertJsonPath('data.status', 'CANCELLED')
            ->assertJsonPath('data.version', 1);

        $this->assertNotNull($response->json('data.cancelledAt'));

        $this->assertSoftDeleted('cst_consultation', [
            'id' => $fixture['consultation']->id,
            'status' => 'CANCELLED',
            'version' => 1,
        ]);

        $this->assertSoftDeleted('cst_participant', [
            'id' => $fixture['participant']->id,
        ]);

        $this->assertSame(['sess-cnl-'.$fixture['consultation']->id], $this->room->deleted);
    }

    public function test_已接诊未开始的会诊也可取消(): void
    {
        $fixture = $this->seedCancelable('ACCEPTED');

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED');
    }

    public function test_进行中的会诊不能取消返回409(): void
    {
        $fixture = $this->seedCancelable('IN_PROGRESS');

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel')
            ->assertStatus(409)
            ->assertJsonPath('code', 40002)
            ->assertJsonPath('msg', '会诊已开始，不能取消');

        $this->assertNotSoftDeleted('cst_consultation', ['id' => $fixture['consultation']->id]);
    }

    public function test_已结束的会诊不能取消返回409(): void
    {
        $fixture = $this->seedCancelable('FINISHED');

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel')
            ->assertStatus(409)
            ->assertJsonPath('code', 40002)
            ->assertJsonPath('msg', '会诊已结束，不能取消');

        $this->assertNotSoftDeleted('cst_consultation', ['id' => $fixture['consultation']->id]);
    }

    public function test_重复取消幂等且不重复调会诊室(): void
    {
        $fixture = $this->seedCancelable('WAITING');

        $first = $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel')
            ->assertStatus(200);

        $second = $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->assertSame($first->json('data.cancelledAt'), $second->json('data.cancelledAt'));
        $this->assertSame(1, count($this->room->deleted));
    }

    public function test_结束房间失败仍取消并标记待重试(): void
    {
        $fixture = $this->seedCancelable('WAITING');
        $this->room->ok = false;

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->assertSoftDeleted('cst_consultation', ['id' => $fixture['consultation']->id]);

        $fresh = \App\Models\CstConsultation::withTrashed()->find($fixture['consultation']->id);
        $this->assertSame(2, $fresh->rtc_sync_status);
    }

    public function test_未建房间的会诊取消不调会诊室(): void
    {
        $fixture = $this->seedCancelable('WAITING', false);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->assertSame([], $this->room->deleted);
    }

    public function test_取消会诊写入服务时间线与审计(): void
    {
        $fixture = $this->seedCancelable('WAITING');

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/cancel')
            ->assertStatus(200);

        $this->assertDatabaseHas('biz_timeline', [
            'owner_type' => 'CONSULTATION',
            'owner_id' => $fixture['consultation']->id,
            'action' => 'CANCEL',
            'from_status' => 'WAITING',
            'to_status' => 'CANCELLED',
        ]);

        $this->assertDatabaseHas('sys_operation_log', [
            'module' => 'consultation',
            'action' => 'cancel',
            'result' => 'SUCCESS',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function seedCancelable(string $status, bool $withRoom = true): array
    {
        $operator = $this->makeUser();

        $consultation = $this->makeConsultation([
            'status' => $status,
            'applicant_id' => $operator->id,
            'version' => 0,
        ]);

        if ($withRoom) {
            $sessionId = 'sess-cnl-'.$consultation->id;

            $consultation->forceFill([
                'rtc_session_id' => $sessionId,
                'room_status' => 'ACTIVE',
                'rtc_status' => 'CONNECTED',
                'media_mode' => 'RTC',
            ])->saveQuietly();
        }

        $participant = $this->makeParticipant($consultation, [
            'user_id' => $operator->id,
            'role' => 1,
            'role_name' => '申请人',
        ]);

        return [
            'operator' => $operator,
            'consultation' => $consultation->refresh(),
            'participant' => $participant,
        ];
    }
}
