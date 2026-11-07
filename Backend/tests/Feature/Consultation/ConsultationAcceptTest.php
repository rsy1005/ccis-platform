<?php

namespace Tests\Feature\Consultation;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.5 会诊接单/分派。
 *
 * 重点：抢单语义（他人已承接 → 409 带 currentAssignee）、本人重复接单幂等、
 * 分派需队列管理员且被分派医生在当班名单内、转交待确认期间不可接单、
 * 接单同时推进承接状态与会诊状态。
 */
class ConsultationAcceptTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    public function test_未登录接单返回401(): void
    {
        $this->postJson(self::URL.'/1/accept', ['version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_版本号缺失返回422(): void
    {
        $doctor = $this->makeUser();
        $consultation = $this->makeConsultation();

        $this->actingAs($doctor, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $doctor = $this->makeUser();

        $this->actingAs($doctor, 'api')
            ->postJson(self::URL.'/999999999/accept', ['version' => 0])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_本人接单成功并同时推进两个状态(): void
    {
        $fixture = $this->seedAcceptFixture();
        $consultation = $fixture['consultation'];

        $this->actingAs($fixture['doctor'], 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', ['version' => 0])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', (string) $consultation->id)
            ->assertJsonPath('data.status', 'ACCEPTED')
            ->assertJsonPath('data.assignment.status', 'ACCEPTED')
            ->assertJsonPath('data.assignment.assigneeId', (string) $fixture['doctor']->id)
            ->assertJsonPath('data.assignment.assigneeName', '李四')
            ->assertJsonPath('data.acceptedDoctorId', (string) $fixture['doctor']->id)
            ->assertJsonPath('data.acceptedDoctorName', '李四')
            ->assertJsonPath('data.acceptedDeptId', (string) $fixture['targetDept']->id)
            ->assertJsonPath('data.acceptedDeptName', '急诊科')
            ->assertJsonPath('data.version', 1);

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $consultation->id,
            'status' => 'ACCEPTED',
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $fixture['doctor']->id,
            'accepted_doctor_id' => $fixture['doctor']->id,
            'accepted_dept_id' => $fixture['targetDept']->id,
            'sla_status' => 'NORMAL',
            'version' => 1,
        ]);

        // 接单后保留 assigned_at，用于首响时长统计
        $this->assertNotNull($consultation->refresh()->assigned_at);
    }

    public function test_已被他人承接返回409并带回当前负责人(): void
    {
        $fixture = $this->seedAcceptFixture();
        $consultation = $fixture['consultation'];
        $other = $this->makeUser(['name' => '王五']);

        $consultation->forceFill([
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $other->id,
            'assigned_at' => now(),
            'status' => 'ACCEPTED',
        ])->save();

        $this->actingAs($fixture['doctor'], 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', ['version' => 0])
            ->assertStatus(409)
            ->assertJsonPath('code', 40010)
            ->assertJsonPath('data.consultationId', (string) $consultation->id)
            ->assertJsonPath('data.currentAssignee.assigneeId', (string) $other->id)
            ->assertJsonPath('data.currentAssignee.assigneeName', '王五');
    }

    public function test_本人重复接单返回幂等结果(): void
    {
        $fixture = $this->seedAcceptFixture();
        $consultation = $fixture['consultation'];
        $doctor = $fixture['doctor'];

        $consultation->forceFill([
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $doctor->id,
            'assigned_at' => now(),
            'status' => 'ACCEPTED',
            'version' => 1,
        ])->save();

        $this->actingAs($doctor, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', ['version' => 1])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '您已承接该申请')
            ->assertJsonPath('data.assignment.assigneeId', (string) $doctor->id);
    }

    public function test_本人重复接单时版本过期仍返回幂等结果(): void
    {
        $fixture = $this->seedAcceptFixture();
        $consultation = $fixture['consultation'];
        $doctor = $fixture['doctor'];

        $consultation->forceFill([
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $doctor->id,
            'assigned_at' => now(),
            'status' => 'ACCEPTED',
            'version' => 1,
        ])->save();

        // 客户端重发旧请求体（version 仍是 0）：应幂等返回 200，而不是 30008
        $this->actingAs($doctor, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', ['version' => 0])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '您已承接该申请')
            ->assertJsonPath('data.assignment.assigneeId', (string) $doctor->id);
    }

    public function test_已被他人承接时版本过期仍返回承接冲突(): void
    {
        $fixture = $this->seedAcceptFixture();
        $consultation = $fixture['consultation'];
        $other = $this->makeUser(['name' => '王五']);

        $consultation->forceFill([
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $other->id,
            'assigned_at' => now(),
            'status' => 'ACCEPTED',
            'version' => 2,
        ])->save();

        // 抢单冲突要带回当前负责人，不能被 version 校验盖成 30008
        $this->actingAs($fixture['doctor'], 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', ['version' => 0])
            ->assertStatus(409)
            ->assertJsonPath('code', 40010)
            ->assertJsonPath('data.currentAssignee.assigneeName', '王五');
    }

    public function test_已取消的会诊单不能接单返回409(): void
    {
        $fixture = $this->seedAcceptFixture();
        $consultation = $fixture['consultation'];
        $consultation->forceFill(['status' => 'CANCELLED'])->save();

        $this->actingAs($fixture['doctor'], 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', ['version' => 0])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_转交待确认期间不能接单返回409(): void
    {
        $fixture = $this->seedAcceptFixture();
        $consultation = $fixture['consultation'];
        $consultation->forceFill(['assignment_status' => 'TRANSFERRING'])->save();

        $this->actingAs($fixture['doctor'], 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', ['version' => 0])
            ->assertStatus(409)
            ->assertJsonPath('code', 40011);
    }

    public function test_版本号不一致返回409(): void
    {
        $fixture = $this->seedAcceptFixture();

        $this->actingAs($fixture['doctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/accept', ['version' => 9])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_队列管理员分派给当班医生成功(): void
    {
        $fixture = $this->seedAcceptFixture();
        $consultation = $fixture['consultation'];
        $admin = $fixture['admin'];
        $target = $this->makeUser([
            'name' => '当班医生',
            'org_id' => $fixture['targetOrg']->id,
            'dept_id' => $fixture['targetDept']->id,
        ]);

        $fixture['queue']->forceFill([
            'admin_user_ids' => [$admin->id],
        ])->save();

        $this->makeShift($fixture['queue'], [$target->id]);

        $this->actingAs($admin, 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/accept', [
                'doctorId' => (string) $target->id,
                'version' => 0,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.acceptedDoctorId', (string) $target->id)
            ->assertJsonPath('data.acceptedDoctorName', '当班医生');

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $consultation->id,
            'assignee_id' => $target->id,
            'assignment_status' => 'ACCEPTED',
        ]);
    }

    public function test_非队列管理员分派返回403(): void
    {
        $fixture = $this->seedAcceptFixture();
        $target = $this->makeUser([
            'name' => '当班医生',
            'org_id' => $fixture['targetOrg']->id,
            'dept_id' => $fixture['targetDept']->id,
        ]);

        $this->makeShift($fixture['queue'], [$target->id]);

        $this->actingAs($fixture['doctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/accept', [
                'doctorId' => (string) $target->id,
                'version' => 0,
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_分派给不在当班名单的医生返回403(): void
    {
        $fixture = $this->seedAcceptFixture();
        $admin = $fixture['admin'];
        $target = $this->makeUser([
            'name' => '非当班医生',
            'org_id' => $fixture['targetOrg']->id,
            'dept_id' => $fixture['targetDept']->id,
        ]);

        $fixture['queue']->forceFill([
            'admin_user_ids' => [$admin->id],
        ])->save();

        $this->actingAs($admin, 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/accept', [
                'doctorId' => (string) $target->id,
                'version' => 0,
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 20005)
            ->assertJsonPath('msg', '被分派医生不在该队列当班名单内');
    }

    /**
     * @return array<string, mixed>
     */
    private function seedAcceptFixture(): array
    {
        $targetOrg = $this->makeOrg('华西医院');
        $targetDept = $this->makeDept($targetOrg, '急诊科');

        $doctor = $this->makeUser([
            'name' => '李四',
            'org_id' => $targetOrg->id,
            'dept_id' => $targetDept->id,
        ]);
        $admin = $this->makeUser([
            'name' => '队列管理员',
            'org_id' => $targetOrg->id,
            'dept_id' => $targetDept->id,
        ]);

        $queue = $this->makeQueue($targetOrg, $targetDept);

        $consultation = $this->makeConsultation([
            'status' => 'WAITING',
            'target_org_id' => $targetOrg->id,
            'target_dept_id' => $targetDept->id,
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
            'version' => 0,
        ]);

        return [
            'doctor' => $doctor,
            'admin' => $admin,
            'targetOrg' => $targetOrg,
            'targetDept' => $targetDept,
            'queue' => $queue,
            'consultation' => $consultation,
        ];
    }
}
