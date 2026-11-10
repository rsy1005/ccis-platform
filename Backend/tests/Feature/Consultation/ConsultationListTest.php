<?php

namespace Tests\Feature\Consultation;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.1 会诊单列表查询。
 *
 * 重点验证「承接状态与会诊状态分开」这条最容易写错的规则，
 * 以及 scope 三个入口、超时冗余字段与兜底值班医生。
 */
class ConsultationListTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    public function test_未登录访问返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001)
            ->assertJsonPath('success', false);
    }

    public function test_默认只返回待接单会诊(): void
    {
        [$viewer, $pending, $accepted] = $this->seedThreeRows();

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 20)
            ->assertJsonPath('data.total', 2);

        $ids = array_column($response->json('data.list'), 'id');

        $this->assertContains((string) $pending->id, $ids);
        $this->assertNotContains((string) $accepted->id, $ids);
    }

    public function test_scope为_min_e时只返回当前用户已接单的会诊(): void
    {
        [$viewer, , $accepted] = $this->seedThreeRows();
        $otherDoctor = $this->makeUser();

        $this->makeConsultation([
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $otherDoctor->id,
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?scope=MINE');

        $response->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->assertSame((string) $accepted->id, $response->json('data.list.0.id'));
    }

    public function test_scope为_al_l时不过滤承接状态(): void
    {
        [$viewer] = $this->seedThreeRows();

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?scope=ALL');

        $response->assertStatus(200)->assertJsonPath('data.total', 3);
    }

    public function test_assignment_status筛选优先于scope(): void
    {
        [$viewer] = $this->seedThreeRows();

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?scope=PENDING&assignmentStatus=ACCEPTED');

        $response->assertStatus(200)->assertJsonPath('data.total', 1);
    }

    public function test_关键字匹配会诊编号与标题(): void
    {
        [$viewer, $pending] = $this->seedThreeRows();

        $byNo = $this->actingAs($viewer, 'api')->getJson(self::URL.'?keyword='.$pending->consult_no);
        $byNo->assertStatus(200)->assertJsonPath('data.total', 1);

        $byTitle = $this->actingAs($viewer, 'api')->getJson(self::URL.'?keyword=急性胸痛');
        $byTitle->assertStatus(200)->assertJsonPath('data.total', 2);
    }

    public function test_waiting_over按实时口径只返回已超时且未接单的会诊(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $queue = $this->makeQueue($org, $dept, ['confirm_limit_minutes' => 30]);

        // 队列时限 30 分钟：45 分钟前建单 → 已超时未接单
        $overdue = $this->ageConsultation($this->makeConsultation([
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
        ]), 45);

        // 10 分钟前建单 → 未超时
        $normal = $this->ageConsultation($this->makeConsultation([
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
        ]), 10);

        // 已超时但已接单：不能出现（语义是「已超时**未接单**」）
        $accepted = $this->ageConsultation($this->makeConsultation([
            'queue_id' => $queue->id,
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $viewer->id,
            'assigned_at' => now(),
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
        ]), 45);

        // scope=ALL：不靠 scope 过滤，只靠 waitingOver 自己的条件
        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?scope=ALL&waitingOver=true');

        $response->assertStatus(200)->assertJsonPath('data.total', 1);

        $ids = array_column($response->json('data.list'), 'id');
        $this->assertContains((string) $overdue->id, $ids);
        $this->assertNotContains((string) $normal->id, $ids);
        $this->assertNotContains((string) $accepted->id, $ids);
    }

    public function test_sla_status按队列时限实时计算(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $queue = $this->makeQueue($org, $dept, ['confirm_limit_minutes' => 30]);

        $normal = $this->ageConsultation($this->makeConsultation(['queue_id' => $queue->id]), 10);
        $warning = $this->ageConsultation($this->makeConsultation(['queue_id' => $queue->id]), 25);
        $overdue = $this->ageConsultation($this->makeConsultation(['queue_id' => $queue->id]), 31);

        $rows = collect($this->actingAs($viewer, 'api')->getJson(self::URL)->json('data.list'))
            ->keyBy('id');

        $this->assertSame('NORMAL', $rows[(string) $normal->id]['slaStatus']);
        $this->assertSame('WARNING', $rows[(string) $warning->id]['slaStatus']);
        $this->assertSame('OVERDUE', $rows[(string) $overdue->id]['slaStatus']);
        $this->assertSame($rows[(string) $normal->id]['assignment']['slaStatus'], 'NORMAL');
        $this->assertSame($rows[(string) $normal->id]['waitingSeconds'], $rows[(string) $normal->id]['assignment']['waitingSeconds']);
    }

    public function test_兜底医生未配置时取当班人员第一人(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $firstOnDuty = $this->makeUser(['name' => '王主任', 'phone' => '13900001111']);
        $queue = $this->makeQueue($org, $dept);
        $this->makeShift($queue, [(int) $firstOnDuty->id]);

        $consultation = $this->makeConsultation(['queue_id' => $queue->id]);

        $row = collect($this->actingAs($viewer, 'api')->getJson(self::URL)->json('data.list'))
            ->firstWhere('id', (string) $consultation->id);

        $this->assertSame((string) $firstOnDuty->id, $row['assignment']['fallbackDoctorId']);
        $this->assertSame('王主任', $row['assignment']['fallbackDoctorName']);
        $this->assertSame('139****1111', $row['assignment']['fallbackDoctorPhone']);
        $this->assertSame($queue->name, $row['assignment']['queueName']);
    }

    public function test_队列既无兜底医生也无当班人员时兜底字段全部为null(): void
    {
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);
        $queue = $this->makeQueue($org, null);
        $consultation = $this->makeConsultation(['queue_id' => $queue->id]);

        $row = collect($this->actingAs($viewer, 'api')->getJson(self::URL)->json('data.list'))
            ->firstWhere('id', (string) $consultation->id);

        $this->assertNull($row['assignment']['fallbackDoctorId']);
        $this->assertNull($row['assignment']['fallbackDoctorName']);
        $this->assertNull($row['assignment']['fallbackDoctorPhone']);
    }

    public function test_远程监护单不混入会诊列表(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $queue = $this->makeQueue($org, $dept);

        $this->makeConsultation([
            'biz_category' => 'CONSULT',
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
        ]);
        $this->makeConsultation([
            'biz_category' => 'MONITOR',
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
            'title' => '基层远程监护视频',
        ]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?scope=ALL');

        $response->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->assertSame('急性胸痛远程会诊', $response->json('data.list.0.title'));
    }

    public function test_分页参数生效(): void
    {
        [$viewer] = $this->seedThreeRows();

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?pageNum=2&pageSize=1');

        $response->assertStatus(200)
            ->assertJsonPath('data.pageNum', 2)
            ->assertJsonPath('data.pageSize', 1)
            ->assertJsonPath('data.total', 2);

        $this->assertCount(1, $response->json('data.list'));
    }

    public function test_page_size超过上限返回422(): void
    {
        $viewer = $this->makeUser();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_非法状态枚举返回422(): void
    {
        $viewer = $this->makeUser();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?status=NOT_A_STATUS')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_列表返回患者编号性别年龄与申请人指定医生(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['name' => '申请医生', 'org_id' => $org->id, 'dept_id' => $dept->id]);
        $doctor = $this->makeUser(['name' => '李四', 'org_id' => $org->id, 'dept_id' => $dept->id]);
        $patient = $this->makePatient();

        $consultation = $this->makeConsultation([
            'patient_id' => $patient->id,
            'applicant_id' => $viewer->id,
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
            'target_doctor_id' => $doctor->id,
        ]);

        $row = collect($this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?scope=ALL')
            ->assertStatus(200)
            ->json('data.list'))
            ->firstWhere('id', (string) $consultation->id);

        $this->assertSame($patient->patient_no, $row['patientNo']);
        $this->assertSame('MALE', $row['gender']);
        $this->assertSame(56, $row['age']);
        $this->assertSame('申请医生', $row['applicantName']);
        $this->assertSame('李四', $row['targetDoctorName']);
    }

    public function test_scope为mine时包含转交待确认的单(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);

        $accepted = $this->makeConsultation([
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $viewer->id,
            'assigned_at' => now(),
        ]);
        // 转交待确认期间原负责人仍是实际负责人，必须仍在「我的会诊」
        $transferring = $this->makeConsultation([
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
            'assignment_status' => 'TRANSFERRING',
            'assignee_id' => $viewer->id,
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?scope=MINE');

        $response->assertStatus(200)->assertJsonPath('data.total', 2);

        $ids = array_column($response->json('data.list'), 'id');
        $this->assertContains((string) $accepted->id, $ids);
        $this->assertContains((string) $transferring->id, $ids);
    }

    public function test_scope为all时按本机构参与范围过滤(): void
    {
        $myOrg = $this->makeOrg('本机构');
        $otherOrg = $this->makeOrg('外部机构');
        $viewer = $this->makeUser(['org_id' => $myOrg->id]);

        $mine = $this->makeConsultation(['applicant_org_id' => $myOrg->id, 'target_org_id' => $otherOrg->id]);
        $this->makeConsultation(['applicant_org_id' => $otherOrg->id, 'target_org_id' => $otherOrg->id]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?scope=ALL');

        $response->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->assertSame((string) $mine->id, $response->json('data.list.0.id'));
    }

    public function test_关键字匹配患者姓名(): void
    {
        $org = $this->makeOrg();
        $viewer = $this->makeUser(['org_id' => $org->id]);
        $patient = $this->makePatient(['name' => '李雷']);
        $matched = $this->makeConsultation([
            'patient_id' => $patient->id,
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
        ]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?keyword='.urlencode('李雷'));

        $response->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->assertSame((string) $matched->id, $response->json('data.list.0.id'));
    }

    public function test_列表行带乐观锁版本号(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);

        // 不复用默认 version=0，避免「字段缺失时误判为 0」也能通过
        $consultation = $this->makeConsultation([
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
            'target_dept_id' => $dept->id,
            'version' => 3,
        ]);

        $row = collect($this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?scope=ALL')
            ->assertStatus(200)
            ->json('data.list'))
            ->firstWhere('id', (string) $consultation->id);

        $this->assertNotNull($row);
        $this->assertSame(3, $row['version']);
    }

    /**
     * 三行基础数据：两条待接单、一条当前用户已接单。
     *
     * @return array{0: User, 1: \App\Models\CstConsultation, 2: \App\Models\CstConsultation, 3: \App\Models\CstConsultation}
     */
    private function seedThreeRows(): array
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $viewer = $this->makeUser(['org_id' => $org->id, 'dept_id' => $dept->id]);
        $queue = $this->makeQueue($org, $dept);

        $common = [
            'applicant_org_id' => $org->id,
            'target_org_id' => $org->id,
            'target_dept_id' => $dept->id,
            'queue_id' => $queue->id,
        ];

        $pending = $this->makeConsultation($common);
        $accepted = $this->makeConsultation($common + [
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $viewer->id,
            'assigned_at' => now(),
        ]);
        $another = $this->makeConsultation($common);

        return [$viewer, $pending, $accepted, $another];
    }
}
