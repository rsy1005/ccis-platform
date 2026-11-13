<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\DepartmentMonitorFixtures;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/interventions — 待预测与干预记录（接口文档 02 §4.2.5）。
 *
 * 注意：本接口未按机构/科室收敛作用域（Service 直接全表查询），
 * 故用唯一关键词隔离，避免受远程测试库预置数据影响。
 */
class DepartmentMonitorInterventionsTest extends TestCase
{
    use DatabaseTransactions;
    use DepartmentMonitorFixtures;

    private const URL = '/api/v1/department-monitor/interventions';

    private const MARK = 'Z9监控独有';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_返回列表字段完整(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient(['gender' => 'FEMALE', 'age' => 55]);
        $admission = $this->makeAdmission($org, $dept, $patient);

        $this->makeIntervention($org, $dept, $patient, $admission, [
            'prediction' => self::MARK.'病情恶化风险 78%',
            'measure' => '上调氧流量',
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?keyword='.self::MARK);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.patientName', $patient->name)
            ->assertJsonPath('data.list.0.gender', 'FEMALE')
            ->assertJsonPath('data.list.0.age', 55)
            ->assertJsonPath('data.list.0.orgName', $org->name)
            ->assertJsonPath('data.list.0.deptName', $dept->name)
            ->assertJsonPath('data.list.0.status', 'PENDING')
            ->assertJsonPath('data.list.0.measure', '上调氧流量');

        $this->assertNotEmpty($response->json('data.list.0.id'));
    }

    public function test_按状态过滤(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();
        $admission = $this->makeAdmission($org, $dept, $patient);

        $this->makeIntervention($org, $dept, $patient, $admission, ['prediction' => self::MARK.'A', 'status' => 'PENDING']);
        $this->makeIntervention($org, $dept, $patient, $admission, ['prediction' => self::MARK.'B', 'status' => 'REVIEWED']);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?keyword='.self::MARK.'&status=PENDING')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.status', 'PENDING');
    }

    public function test_关键词匹配干预措施(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();
        $admission = $this->makeAdmission($org, $dept, $patient);

        $this->makeIntervention($org, $dept, $patient, $admission, ['measure' => self::MARK.'静脉泵入乌拉地尔']);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?keyword='.self::MARK)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.measure', self::MARK.'静脉泵入乌拉地尔');
    }

    public function test_非法状态返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?status=UNKNOWN')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}