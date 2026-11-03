<?php

namespace Tests\Feature\Consultation;

use App\Models\CstConsultation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.6 开始会诊。
 *
 * 重点：仅已接诊可开始、只写业务状态不写 started_at / rtc_status（这两个字段
 * 由会诊室在首次入会时写入）、版本号可选但传了就校验。
 */
class ConsultationStartTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    public function test_未登录开始会诊返回401(): void
    {
        $this->postJson(self::URL.'/1/start')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/999999999/start')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_已接诊的会诊单开始成功(): void
    {
        $consultation = $this->seedStartFixture();
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/start')
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', (string) $consultation->id)
            ->assertJsonPath('data.status', 'IN_PROGRESS')
            ->assertJsonPath('data.version', 2);

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $consultation->id,
            'status' => 'IN_PROGRESS',
            'version' => 2,
        ]);
    }

    public function test_开始会诊不写started_at与rtc_status(): void
    {
        $consultation = $this->seedStartFixture();
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/start')
            ->assertStatus(200)
            // started_at 由会诊室写入，主系统先调本接口时为 null
            ->assertJsonPath('data.startedAt', null)
            ->assertJsonPath('data.rtcStatus', 'NOT_CONNECTED');

        $fresh = $consultation->refresh();

        $this->assertNull($fresh->started_at);
        $this->assertSame('NOT_CONNECTED', $fresh->rtc_status);
    }

    public function test_待接诊的会诊单不能开始返回409(): void
    {
        $consultation = $this->makeConsultation([
            'status' => 'WAITING',
            'assignment_status' => 'PENDING',
            'version' => 0,
        ]);
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/start')
            ->assertStatus(409)
            ->assertJsonPath('code', 40002)
            ->assertJsonPath('msg', '仅已接诊的会诊单可开始');
    }

    public function test_已结束的会诊单不能开始返回409(): void
    {
        $consultation = $this->makeConsultation([
            'status' => 'FINISHED',
            'assignment_status' => 'ACCEPTED',
            'version' => 0,
        ]);
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/start')
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_传版本号且不一致返回409(): void
    {
        $consultation = $this->seedStartFixture();
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/start', ['version' => 9])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_传版本号且一致时正常开始(): void
    {
        $consultation = $this->seedStartFixture();
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/start', ['version' => 1])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'IN_PROGRESS');
    }

    public function test_开始会诊写入服务时间线(): void
    {
        $consultation = $this->seedStartFixture();
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/start')
            ->assertStatus(200);

        $this->assertDatabaseHas('biz_timeline', [
            'owner_type' => 'CONSULTATION',
            'owner_id' => $consultation->id,
            'action' => 'START',
            'from_status' => 'ACCEPTED',
            'to_status' => 'IN_PROGRESS',
        ]);
    }

    /**
     * 已接诊状态的会诊单。
     */
    private function seedStartFixture(): CstConsultation
    {
        $doctor = $this->makeUser(['name' => '李四']);

        return $this->makeConsultation([
            'status' => 'ACCEPTED',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $doctor->id,
            'version' => 1,
        ]);
    }
}
