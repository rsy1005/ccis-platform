<?php

namespace Tests\Feature\Consultation;

use App\Models\CstConsultationHandover;
use App\Models\CstParticipant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.21～4.3.24 会诊转交族。
 *
 * 重点：发起转交只置 TRANSFERRING 不换负责人、接受后才切换 assignee_id、
 * 拒绝后原负责人继续跟进、重复提交与已处理记录的冲突码、转交记录倒序查询。
 */
class ConsultationHandoverTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    // ==================== 4.3.21 发起转交 ====================

    public function test_未登录发起转交返回401(): void
    {
        $this->postJson(self::URL.'/1/handover', ['reason' => '转交', 'version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_转交原因缺失返回422(): void
    {
        $fixture = $this->seedHandoverFixture();

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', ['version' => 1])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_发起转交后只置转交待确认且负责人不变(): void
    {
        $fixture = $this->seedHandoverFixture();
        $target = $fixture['targetDoctor'];

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetDoctorId' => (string) $target->id,
                'reason' => '需心内科专科评估',
                'version' => 1,
            ])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.consultationId', (string) $fixture['consultation']->id)
            ->assertJsonPath('data.assignmentStatus', 'TRANSFERRING')
            ->assertJsonPath('data.handover.status', 'PENDING')
            ->assertJsonPath('data.handover.fromDoctorId', (string) $fixture['assignee']->id)
            ->assertJsonPath('data.handover.fromDoctorName', '李四')
            ->assertJsonPath('data.handover.toDoctorId', (string) $target->id)
            ->assertJsonPath('data.handover.toDoctorName', '王五')
            ->assertJsonPath('data.handover.reason', '需心内科专科评估')
            ->assertJsonPath('data.version', 2);

        $fresh = $fixture['consultation']->refresh();

        // 承接状态变了，负责人不变
        $this->assertSame('TRANSFERRING', $fresh->assignment_status);
        $this->assertSame((int) $fixture['assignee']->id, (int) $fresh->assignee_id);
        $this->assertSame('ACCEPTED', $fresh->status);
    }

    public function test_转交目标与队列都未传返回422(): void
    {
        $fixture = $this->seedHandoverFixture();

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'reason' => '转交',
                'version' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10002);
    }

    public function test_未接单的会诊不允许发起转交返回409(): void
    {
        $fixture = $this->seedHandoverFixture();
        $consultation = $fixture['consultation'];
        $consultation->forceFill(['assignment_status' => 'PENDING', 'assignee_id' => null])->save();

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$consultation->id.'/handover', [
                'targetDoctorId' => (string) $fixture['targetDoctor']->id,
                'reason' => '转交',
                'version' => 1,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_转交待确认期间再次转交返回409(): void
    {
        $fixture = $this->seedHandoverFixture();

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetDoctorId' => (string) $fixture['targetDoctor']->id,
                'reason' => '首次转交',
                'version' => 1,
            ])
            ->assertStatus(200);

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetDoctorId' => (string) $fixture['targetDoctor']->id,
                'reason' => '再次转交',
                'version' => 2,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40011);
    }

    public function test_同一会诊重复提交转交返回409(): void
    {
        $fixture = $this->seedHandoverFixture();

        // 手工造一条待确认记录，绕开转交待确认的冲突码
        CstConsultationHandover::query()->create([
            'consultation_id' => $fixture['consultation']->id,
            'from_doctor_id' => $fixture['assignee']->id,
            'to_doctor_id' => $fixture['targetDoctor']->id,
            'reason' => '已有转交',
            'status' => 'PENDING',
            'created_by' => $fixture['assignee']->id,
            'expires_at' => Carbon::now()->addMinutes(30),
        ]);

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetDoctorId' => (string) $fixture['targetDoctor']->id,
                'reason' => '重复转交',
                'version' => 1,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40009);
    }

    public function test_非负责人且非队列管理员发起转交返回403(): void
    {
        $fixture = $this->seedHandoverFixture();
        $stranger = $this->makeUser(['name' => '无关人员']);

        $this->actingAs($stranger, 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetDoctorId' => (string) $fixture['targetDoctor']->id,
                'reason' => '转交',
                'version' => 1,
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_队列管理员可以发起转交(): void
    {
        $fixture = $this->seedHandoverFixture();
        $admin = $fixture['admin'];

        $fixture['queue']->forceFill(['admin_user_ids' => [$admin->id]])->save();

        $this->actingAs($admin, 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetDoctorId' => (string) $fixture['targetDoctor']->id,
                'reason' => '队列管理员转交',
                'version' => 1,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.assignmentStatus', 'TRANSFERRING');
    }

    public function test_版本号不一致返回409(): void
    {
        $fixture = $this->seedHandoverFixture();

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetDoctorId' => (string) $fixture['targetDoctor']->id,
                'reason' => '转交',
                'version' => 9,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_转给值班队列成功(): void
    {
        $fixture = $this->seedHandoverFixture();
        // 队列唯一键是 (org_id, dept_id, source)，换一个来源才能并存
        $otherQueue = $this->makeQueue($fixture['targetOrg'], $fixture['targetDept'], ['source' => 'EMERGENCY']);

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetQueueId' => (string) $otherQueue->id,
                'reason' => '转给心内科值班',
                'version' => 1,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.handover.toQueueId', (string) $otherQueue->id)
            ->assertJsonPath('data.handover.toDoctorId', null);
    }

    // ==================== 4.3.22 接受转交 ====================

    public function test_接受转交后切换负责人并写参与人(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/accept', [
                'handoverId' => (string) $handover->id,
                'version' => 2,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.assignment.status', 'ACCEPTED')
            ->assertJsonPath('data.assignment.assigneeId', (string) $fixture['targetDoctor']->id)
            ->assertJsonPath('data.assignment.assigneeName', '王五')
            ->assertJsonPath('data.handover.status', 'ACCEPTED')
            ->assertJsonPath('data.version', 3);

        $fresh = $fixture['consultation']->refresh();

        $this->assertSame('ACCEPTED', $fresh->assignment_status);
        $this->assertSame((int) $fixture['targetDoctor']->id, (int) $fresh->assignee_id);
        // 会诊 status 不受影响
        $this->assertSame('ACCEPTED', $fresh->status);
    }

    public function test_接受转交后原负责人降为参与方(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);

        // 原负责人原本是接诊（role=2）
        $this->makeParticipant($fixture['consultation'], [
            'user_id' => $fixture['assignee']->id,
            'role' => 2,
            'role_name' => '接诊',
            'name' => '李四',
        ]);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/accept', [
                'handoverId' => (string) $handover->id,
                'version' => 2,
            ])
            ->assertStatus(200);

        // 原负责人降为参与方
        $this->assertDatabaseHas('cst_participant', [
            'consultation_id' => $fixture['consultation']->id,
            'user_id' => $fixture['assignee']->id,
            'role' => 3,
        ]);

        // 接收人成为接诊
        $this->assertDatabaseHas('cst_participant', [
            'consultation_id' => $fixture['consultation']->id,
            'user_id' => $fixture['targetDoctor']->id,
            'role' => 2,
        ]);
    }

    public function test_接受转交时接收人已以参与方存在则复用该行(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);

        // 接收人此前已被手工补录为参与方（role=3），接受转交应更新为接诊而不是新增行
        $this->makeParticipant($fixture['consultation'], [
            'user_id' => $fixture['targetDoctor']->id,
            'role' => 3,
            'role_name' => '参与方',
            'name' => '王五',
        ]);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/accept', [
                'handoverId' => (string) $handover->id,
                'version' => 2,
            ])
            ->assertStatus(200);

        $this->assertSame(1, CstParticipant::query()
            ->where('consultation_id', $fixture['consultation']->id)
            ->where('user_id', $fixture['targetDoctor']->id)
            ->count());

        $this->assertDatabaseHas('cst_participant', [
            'consultation_id' => $fixture['consultation']->id,
            'user_id' => $fixture['targetDoctor']->id,
            'role' => 2,
            'role_name' => '接诊',
        ]);
    }

    public function test_接受转交时他人无权处理返回403(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);
        $stranger = $this->makeUser(['name' => '无关人员']);

        $this->actingAs($stranger, 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/accept', [
                'handoverId' => (string) $handover->id,
                'version' => 2,
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_重复接受转交返回409(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/accept', [
                'handoverId' => (string) $handover->id,
                'version' => 2,
            ])
            ->assertStatus(200);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/accept', [
                'handoverId' => (string) $handover->id,
                'version' => 3,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_转交记录不存在返回404(): void
    {
        $fixture = $this->seedHandoverFixture();

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/accept', [
                'handoverId' => '999999999',
                'version' => 2,
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    // ==================== 转交超时补偿 ====================

    public function test_转交超时后接受返回409并把记录置为已过期(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);
        $handover->forceFill(['expires_at' => Carbon::now()->subMinute()])->save();

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/accept', [
                'handoverId' => (string) $handover->id,
                'version' => 2,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002)
            ->assertJsonPath('msg', '该转交记录已超时');

        // 记录置 EXPIRED，承接状态回退 ACCEPTED（负责人不变）
        $this->assertDatabaseHas('cst_consultation_handover', [
            'id' => $handover->id,
            'status' => 'EXPIRED',
        ]);

        $fresh = $fixture['consultation']->refresh();
        $this->assertSame('ACCEPTED', $fresh->assignment_status);
        $this->assertSame((int) $fixture['assignee']->id, (int) $fresh->assignee_id);
    }

    public function test_转交超时后可再次发起转交(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);
        $handover->forceFill(['expires_at' => Carbon::now()->subMinute()])->save();

        $this->actingAs($fixture['assignee'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover', [
                'targetDoctorId' => (string) $fixture['targetDoctor']->id,
                'reason' => '重新转交',
                'version' => 2,
            ])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.assignmentStatus', 'TRANSFERRING')
            ->assertJsonPath('data.handover.status', 'PENDING');

        $this->assertDatabaseHas('cst_consultation_handover', [
            'id' => $handover->id,
            'status' => 'EXPIRED',
        ]);

        $this->assertSame(
            2,
            CstConsultationHandover::query()
                ->where('consultation_id', $fixture['consultation']->id)
                ->count()
        );
    }

    public function test_定时任务收敛超时的转交记录(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);
        $handover->forceFill(['expires_at' => Carbon::now()->subMinute()])->save();

        $this->artisan('consultation:handover-expire')->assertSuccessful();

        $this->assertDatabaseHas('cst_consultation_handover', [
            'id' => $handover->id,
            'status' => 'EXPIRED',
        ]);

        $fresh = $fixture['consultation']->refresh();
        $this->assertSame('ACCEPTED', $fresh->assignment_status);
        $this->assertSame((int) $fixture['assignee']->id, (int) $fresh->assignee_id);
    }

    // ==================== 4.3.23 拒绝承接 ====================

    public function test_拒绝承接后原负责人继续跟进(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/reject', [
                'handoverId' => (string) $handover->id,
                'reason' => '当班已满，无法承接',
                'version' => 2,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.assignmentStatus', 'ACCEPTED')
            ->assertJsonPath('data.assigneeId', (string) $fixture['assignee']->id)
            ->assertJsonPath('data.assigneeName', '李四')
            ->assertJsonPath('data.handover.status', 'REJECTED')
            ->assertJsonPath('data.handover.rejectReason', '当班已满，无法承接')
            ->assertJsonPath('data.version', 3);

        $fresh = $fixture['consultation']->refresh();

        $this->assertSame('ACCEPTED', $fresh->assignment_status);
        $this->assertSame((int) $fixture['assignee']->id, (int) $fresh->assignee_id);
    }

    public function test_拒绝原因为空返回422(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/reject', [
                'handoverId' => (string) $handover->id,
                'version' => 2,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10002);
    }

    public function test_重复拒绝返回409(): void
    {
        $fixture = $this->seedHandoverFixture();
        $handover = $this->createPendingHandover($fixture);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/reject', [
                'handoverId' => (string) $handover->id,
                'reason' => '无法承接',
                'version' => 2,
            ])
            ->assertStatus(200);

        $this->actingAs($fixture['targetDoctor'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/handover/reject', [
                'handoverId' => (string) $handover->id,
                'reason' => '再次拒绝',
                'version' => 3,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    // ==================== 4.3.24 转交记录查询 ====================

    public function test_转交记录倒序返回(): void
    {
        $fixture = $this->seedHandoverFixture();

        $first = CstConsultationHandover::query()->create([
            'consultation_id' => $fixture['consultation']->id,
            'from_doctor_id' => $fixture['assignee']->id,
            'to_doctor_id' => $fixture['targetDoctor']->id,
            'reason' => '首次转交',
            'status' => 'ACCEPTED',
            'created_by' => $fixture['assignee']->id,
            'created_at' => Carbon::now()->subMinutes(10),
            'handled_by' => $fixture['targetDoctor']->id,
            'handled_at' => Carbon::now()->subMinutes(5),
            'expires_at' => Carbon::now()->addMinutes(20),
        ]);

        $second = CstConsultationHandover::query()->create([
            'consultation_id' => $fixture['consultation']->id,
            'from_doctor_id' => $fixture['assignee']->id,
            'to_doctor_id' => $fixture['targetDoctor']->id,
            'reason' => '再次转交',
            'status' => 'PENDING',
            'created_by' => $fixture['assignee']->id,
            'created_at' => Carbon::now(),
            'expires_at' => Carbon::now()->addMinutes(30),
        ]);

        $response = $this->actingAs($fixture['assignee'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/handovers');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.truncated', false)
            ->assertJsonPath('data.list.0.id', (string) $second->id)
            ->assertJsonPath('data.list.0.status', 'PENDING')
            ->assertJsonPath('data.list.0.reason', '再次转交')
            ->assertJsonPath('data.list.0.rejectReason', null)
            ->assertJsonPath('data.list.1.id', (string) $first->id)
            ->assertJsonPath('data.list.1.status', 'ACCEPTED')
            ->assertJsonPath('data.list.1.fromDoctorName', '李四')
            ->assertJsonPath('data.list.1.toDoctorName', '王五')
            ->assertJsonPath('data.list.1.createdByName', '李四');
    }

    public function test_转交记录为空时返回空列表(): void
    {
        $fixture = $this->seedHandoverFixture();

        $this->actingAs($fixture['assignee'], 'api')
            ->getJson(self::URL.'/'.$fixture['consultation']->id.'/handovers')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.truncated', false)
            ->assertJsonPath('data.list', []);
    }

    public function test_查询不存在会诊的转交记录返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/999999999/handovers')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    /**
     * 已接单、已有负责人与队列的会诊。
     *
     * @return array<string, mixed>
     */
    private function seedHandoverFixture(): array
    {
        $targetOrg = $this->makeOrg('华西医院');
        $targetDept = $this->makeDept($targetOrg, '急诊科');

        $assignee = $this->makeUser([
            'name' => '李四',
            'org_id' => $targetOrg->id,
            'dept_id' => $targetDept->id,
        ]);
        $targetDoctor = $this->makeUser([
            'name' => '王五',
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
            'status' => 'ACCEPTED',
            'target_org_id' => $targetOrg->id,
            'target_dept_id' => $targetDept->id,
            'queue_id' => $queue->id,
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $assignee->id,
            'assigned_at' => Carbon::now()->subMinutes(10),
            'sla_deadline' => Carbon::now()->addMinutes(20),
            'version' => 1,
        ]);

        return [
            'assignee' => $assignee,
            'targetDoctor' => $targetDoctor,
            'admin' => $admin,
            'targetOrg' => $targetOrg,
            'targetDept' => $targetDept,
            'queue' => $queue,
            'consultation' => $consultation,
        ];
    }

    /**
     * 造一条待确认的转交记录（会诊已处于 TRANSFERRING）。
     *
     * @param  array<string, mixed>  $fixture
     */
    private function createPendingHandover(array $fixture): CstConsultationHandover
    {
        $handover = CstConsultationHandover::query()->create([
            'consultation_id' => $fixture['consultation']->id,
            'from_doctor_id' => $fixture['assignee']->id,
            'to_doctor_id' => $fixture['targetDoctor']->id,
            'reason' => '需心内科专科评估',
            'status' => 'PENDING',
            'created_by' => $fixture['assignee']->id,
            'expires_at' => Carbon::now()->addMinutes(30),
        ]);

        $fixture['consultation']->forceFill([
            'assignment_status' => 'TRANSFERRING',
            'version' => 2,
        ])->save();

        return $handover;
    }
}
