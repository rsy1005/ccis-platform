<?php

namespace Tests\Feature\Consultation;

use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\Support\FakeRoomClient;
use Tests\TestCase;

/**
 * 4.3.4 修改会诊单。
 *
 * 重点：仅待接诊可改、乐观锁冲突 409、变更目标医生重建房间、
 * 转交待确认期间不可改、未指定医生且无队列时 422。
 */
class ConsultationUpdateTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private FakeRoomClient $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->room = new FakeRoomClient;
        $this->app->instance(RoomClientInterface::class, $this->room);
    }

    public function test_未登录修改返回401(): void
    {
        $this->putJson('/api/v1/consultations/1', ['version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->putJson('/api/v1/consultations/999999999', ['version' => 0])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_版本号缺失返回422(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $this->actingAs($operator, 'api')
            ->putJson('/api/v1/consultations/'.$consultation->id, ['title' => '新标题'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_修改标题与备注成功(): void
    {
        $fixture = $this->seedUpdateFixture();
        $consultation = $fixture['consultation'];

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$consultation->id, [
                'title' => '急性胸痛远程会诊（改）',
                'remark' => '改派心内科值班医生',
                'version' => 0,
            ])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', (string) $consultation->id)
            ->assertJsonPath('data.title', '急性胸痛远程会诊（改）')
            ->assertJsonPath('data.remark', '改派心内科值班医生')
            ->assertJsonPath('data.status', 'WAITING')
            ->assertJsonPath('data.version', 1);

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $consultation->id,
            'title' => '急性胸痛远程会诊（改）',
            'remark' => '改派心内科值班医生',
            'version' => 1,
        ]);
    }

    public function test_版本号不一致返回409(): void
    {
        $fixture = $this->seedUpdateFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$fixture['consultation']->id, [
                'title' => '新标题',
                'version' => 9,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_已接诊的会诊单不允许修改返回409(): void
    {
        $fixture = $this->seedUpdateFixture();
        $consultation = $fixture['consultation'];
        $consultation->forceFill(['status' => 'ACCEPTED'])->save();

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$consultation->id, [
                'title' => '新标题',
                'version' => 0,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002)
            ->assertJsonPath('msg', '仅待接诊的会诊单可修改');
    }

    public function test_转交待确认期间不允许修改返回409(): void
    {
        $fixture = $this->seedUpdateFixture();
        $consultation = $fixture['consultation'];
        $consultation->forceFill(['assignment_status' => 'TRANSFERRING'])->save();

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$consultation->id, [
                'title' => '新标题',
                'version' => 0,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40011);
    }

    public function test_变更目标医生后重建房间并更新目标字段(): void
    {
        $fixture = $this->seedUpdateFixture();
        $consultation = $fixture['consultation'];
        $newDoctor = $this->makeUser([
            'name' => '王五',
            'org_id' => $fixture['targetOrg']->id,
            'dept_id' => $fixture['targetDept']->id,
        ]);

        // 房间字段由会诊室写入，夹具用 forceFill 模拟
        $consultation->forceFill(['rtc_session_id' => 'sess-cns-60001'])->saveQuietly();

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$consultation->id, [
                'targetDoctorId' => (string) $newDoctor->id,
                'version' => 0,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.targetDoctorId', (string) $newDoctor->id);

        // 先结束旧房间，再按同一 consultNo 建房
        $this->assertSame(['sess-cns-60001'], $this->room->deleted);
        $this->assertCount(1, $this->room->calls);
        $this->assertSame($consultation->consult_no, $this->room->calls[0]['consultNo']);

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $consultation->id,
            'target_doctor_id' => $newDoctor->id,
        ]);
    }

    public function test_只改标题不重建房间(): void
    {
        $fixture = $this->seedUpdateFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$fixture['consultation']->id, [
                'title' => '新标题',
                'version' => 0,
            ])
            ->assertStatus(200);

        $this->assertSame([], $this->room->deleted);
        $this->assertSame([], $this->room->calls);
    }

    public function test_指定不存在的医生返回404(): void
    {
        $fixture = $this->seedUpdateFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$fixture['consultation']->id, [
                'targetDoctorId' => '999999999',
                'version' => 0,
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '指定医生不存在');
    }

    public function test_清空指定医生后目标机构无值班队列返回422(): void
    {
        $fixture = $this->seedUpdateFixture();
        $otherOrg = $this->makeOrg('无队列医院');

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$fixture['consultation']->id, [
                'targetHospitalId' => (string) $otherOrg->id,
                'targetDoctorId' => null,
                'version' => 0,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 40020);
    }

    public function test_只改目标机构时未传的科室与医生沿用原值(): void
    {
        $fixture = $this->seedUpdateFixture();
        $otherOrg = $this->makeOrg('第二医院');
        $otherDept = $this->makeDept($otherOrg);
        $this->makeUsableQueue($otherOrg, $otherDept);

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$fixture['consultation']->id, [
                'targetHospitalId' => (string) $otherOrg->id,
                'version' => 0,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.targetOrgId', (string) $otherOrg->id)
            // 未传的科室与指定医生沿用原值，不再被静默清空
            ->assertJsonPath('data.targetDeptId', (string) $fixture['targetDept']->id)
            ->assertJsonPath('data.targetDoctorId', (string) $fixture['doctor']->id);
    }

    public function test_显式传空清空指定医生(): void
    {
        $fixture = $this->seedUpdateFixture();

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$fixture['consultation']->id, [
                'targetDoctorId' => null,
                'version' => 0,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.targetDoctorId', null);

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $fixture['consultation']->id,
            'target_doctor_id' => null,
        ]);
    }

    public function test_目标机构字段名两个都接受(): void
    {
        $fixture = $this->seedUpdateFixture();
        $otherOrg = $this->makeOrg('第二医院');
        $otherDept = $this->makeDept($otherOrg);
        $this->makeQueue($otherOrg, $otherDept);

        $this->actingAs($fixture['operator'], 'api')
            ->putJson('/api/v1/consultations/'.$fixture['consultation']->id, [
                'targetHospitalId' => (string) $otherOrg->id,
                'targetDeptId' => (string) $otherDept->id,
                'version' => 0,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.targetOrgId', (string) $otherOrg->id)
            ->assertJsonPath('data.targetDeptId', (string) $otherDept->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function seedUpdateFixture(): array
    {
        $applicantOrg = $this->makeOrg('成都市急救中心');
        $targetOrg = $this->makeOrg('华西医院');
        $targetDept = $this->makeDept($targetOrg, '急诊科');

        $operator = $this->makeUser([
            'name' => '申请医生',
            'org_id' => $applicantOrg->id,
        ]);
        $doctor = $this->makeUser([
            'name' => '李四',
            'org_id' => $targetOrg->id,
            'dept_id' => $targetDept->id,
        ]);

        $queue = $this->makeUsableQueue($targetOrg, $targetDept);

        $consultation = $this->makeConsultation([
            'title' => '急性胸痛远程会诊',
            'status' => 'WAITING',
            'applicant_id' => $operator->id,
            'applicant_org_id' => $applicantOrg->id,
            'target_org_id' => $targetOrg->id,
            'target_dept_id' => $targetDept->id,
            'target_doctor_id' => $doctor->id,
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
            'version' => 0,
        ]);

        return [
            'operator' => $operator,
            'doctor' => $doctor,
            'targetOrg' => $targetOrg,
            'targetDept' => $targetDept,
            'consultation' => $consultation,
        ];
    }
}
