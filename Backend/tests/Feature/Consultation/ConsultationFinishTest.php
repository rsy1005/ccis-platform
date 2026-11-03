<?php

namespace Tests\Feature\Consultation;

use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\Support\FakeRoomClient;
use Tests\TestCase;

/**
 * 4.3.7 结束会诊。
 *
 * 重点：IN_PROGRESS → FINISHED、只写业务字段不写 finished_at / room_status、
 * 结束房间失败只记 rtc_sync_status=2 不回滚业务、重复结束幂等、
 * 意见快照同时落 cst_consultation.conclusion 与 cst_opinion 明细。
 */
class ConsultationFinishTest extends TestCase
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

    public function test_未登录结束会诊返回401(): void
    {
        $this->postJson(self::URL.'/1/finish')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/999999999/finish')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_结束会诊成功并写入快照与意见明细(): void
    {
        $fixture = $this->seedFinishFixture();
        $consultation = $fixture['consultation'];
        $operator = $fixture['operator'];
        $conclusion = '考虑急性冠脉综合征，建议绕行急诊直达导管室';

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/finish', [
                'conclusion' => $conclusion,
            ])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', (string) $consultation->id)
            ->assertJsonPath('data.status', 'FINISHED')
            ->assertJsonPath('data.conclusion', $conclusion)
            ->assertJsonPath('data.version', 3);

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $consultation->id,
            'status' => 'FINISHED',
            'conclusion' => $conclusion,
            'version' => 3,
        ]);

        $this->assertNotNull($consultation->refresh()->conclusion_at);

        // 意见明细同步落一条
        $this->assertDatabaseHas('cst_opinion', [
            'consultation_id' => $consultation->id,
            'content' => $conclusion,
            'recorder_id' => $operator->id,
            'recorder_name' => $operator->name,
        ]);
    }

    public function test_结束会诊结束外部房间(): void
    {
        $fixture = $this->seedFinishFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/finish')
            ->assertStatus(200);

        $this->assertSame(['sess-cns-60001'], $this->room->deleted);
    }

    public function test_结束会诊不写finished_at与room_status(): void
    {
        $fixture = $this->seedFinishFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/finish')
            ->assertStatus(200)
            // finished_at 由会诊室结束房间时写入，主系统不写
            ->assertJsonPath('data.finishedAt', null)
            ->assertJsonPath('data.rtcSyncStatus', 1);

        $fresh = $fixture['consultation']->refresh();

        $this->assertNull($fresh->finished_at);
        // room_status 由会诊室写，主系统不碰
        $this->assertSame('ACTIVE', $fresh->room_status);
    }

    public function test_结束房间失败只标记待重试不回滚业务(): void
    {
        $fixture = $this->seedFinishFixture();
        $this->room->ok = false;

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/finish')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'FINISHED')
            ->assertJsonPath('data.rtcSyncStatus', 2);

        $fresh = $fixture['consultation']->refresh();

        $this->assertSame('FINISHED', $fresh->status);
        $this->assertSame(2, $fresh->rtc_sync_status);
    }

    public function test_未传结论时不写意见明细(): void
    {
        $fixture = $this->seedFinishFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/finish')
            ->assertStatus(200)
            ->assertJsonPath('data.conclusion', null);

        $this->assertDatabaseMissing('cst_opinion', [
            'consultation_id' => $fixture['consultation']->id,
        ]);
    }

    public function test_重复结束会诊幂等返回当前结果(): void
    {
        $fixture = $this->seedFinishFixture();
        $consultation = $fixture['consultation'];
        $operator = $fixture['operator'];

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/finish', ['conclusion' => '首次结论'])
            ->assertStatus(200)
            ->assertJsonPath('data.conclusion', '首次结论');

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/finish', ['conclusion' => '二次结论'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'FINISHED')
            // 幂等：不覆盖已写入的结论，不重复写意见明细
            ->assertJsonPath('data.conclusion', '首次结论');

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $consultation->id,
            'conclusion' => '首次结论',
        ]);

        $this->assertSame(1, \App\Models\CstOpinion::query()
            ->where('consultation_id', $consultation->id)
            ->count());
    }

    public function test_已取消的会诊单不能结束返回409(): void
    {
        $fixture = $this->seedFinishFixture();
        $consultation = $fixture['consultation'];
        $consultation->forceFill(['status' => 'CANCELLED'])->save();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/finish')
            ->assertStatus(409)
            ->assertJsonPath('code', 40002)
            ->assertJsonPath('msg', '会诊已取消，不能结束');
    }

    public function test_未开始的会诊单不能结束返回409(): void
    {
        $fixture = $this->seedFinishFixture();
        $consultation = $fixture['consultation'];
        $consultation->forceFill(['status' => 'ACCEPTED'])->save();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/finish')
            ->assertStatus(409)
            ->assertJsonPath('code', 40002)
            ->assertJsonPath('msg', '仅进行中的会诊单可结束');
    }

    public function test_传版本号且不一致返回409(): void
    {
        $fixture = $this->seedFinishFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/finish', ['version' => 9])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_传版本号且一致时正常结束(): void
    {
        $fixture = $this->seedFinishFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/finish', ['version' => 2])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'FINISHED');
    }

    public function test_结束会诊写入服务时间线(): void
    {
        $fixture = $this->seedFinishFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/finish')
            ->assertStatus(200);

        $this->assertDatabaseHas('biz_timeline', [
            'owner_type' => 'CONSULTATION',
            'owner_id' => $fixture['consultation']->id,
            'action' => 'COMPLETE',
            'from_status' => 'IN_PROGRESS',
            'to_status' => 'FINISHED',
        ]);
    }

    /**
     * 进行中的会诊单（已接诊、已开会诊室房间）。
     *
     * @return array<string, mixed>
     */
    private function seedFinishFixture(): array
    {
        $doctor = $this->makeUser(['name' => '李四']);

        $consultation = $this->makeConsultation([
            'status' => 'IN_PROGRESS',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $doctor->id,
            'assigned_at' => Carbon::now()->subMinutes(10),
            'media_mode' => 'RTC',
            'rtc_sync_status' => 1,
            'version' => 2,
        ]);

        // 房间字段由会诊室写入，夹具用 forceFill 模拟
        $consultation->forceFill([
            'rtc_session_id' => 'sess-cns-60001',
            'room_id' => 'room-cns-60001',
            'room_status' => 'ACTIVE',
            'rtc_status' => 'CONNECTED',
        ])->saveQuietly();

        return [
            'operator' => $doctor,
            'consultation' => $consultation->refresh(),
        ];
    }
}
