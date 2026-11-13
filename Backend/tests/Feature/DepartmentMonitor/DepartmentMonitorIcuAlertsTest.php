<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\DepartmentMonitorFixtures;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/icu-alerts — ICU 预警筛查列表（接口文档 02 §4.2.4）。
 */
class DepartmentMonitorIcuAlertsTest extends TestCase
{
    use DatabaseTransactions;
    use DepartmentMonitorFixtures;

    private const URL = '/api/v1/department-monitor/icu-alerts';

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
        $patient = $this->makePatient(['gender' => 'MALE', 'age' => 66]);
        $admission = $this->makeAdmission($org, $dept, $patient);
        $this->makeIcuAlert($org, $dept, $patient, $admission);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.patientName', $patient->name)
            ->assertJsonPath('data.list.0.gender', 'MALE')
            ->assertJsonPath('data.list.0.age', 66)
            ->assertJsonPath('data.list.0.orgName', $org->name)
            ->assertJsonPath('data.list.0.deptName', $dept->name)
            ->assertJsonPath('data.list.0.bedNo', $admission->bed_no)
            ->assertJsonPath('data.list.0.status', 'PENDING');

        $this->assertNotEmpty($response->json('data.list.0.id'));
        $this->assertEquals(9, $response->json('data.list.0.score'));
    }

    public function test_按状态过滤(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();
        $admission = $this->makeAdmission($org, $dept, $patient);

        $this->makeIcuAlert($org, $dept, $patient, $admission, ['status' => 'PENDING']);
        $this->makeIcuAlert($org, $dept, $patient, $admission, ['status' => 'HANDLED']);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id.'&status=PENDING')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.status', 'PENDING');
    }

    public function test_关键词匹配预警项目(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();
        $admission = $this->makeAdmission($org, $dept, $patient);

        $this->makeIcuAlert($org, $dept, $patient, $admission, ['alert_item' => '血气异常']);
        $this->makeIcuAlert($org, $dept, $patient, $admission, ['alert_item' => '血压升高']);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id.'&keyword=血气')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.alertItem', '血气异常');
    }

    public function test_关键词匹配患者姓名(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $admission = $this->makeAdmission($org, $dept, $this->makePatient(['name' => '刘志强']));

        $this->makeIcuAlert($org, $dept, $admission->patient, $admission);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id.'&keyword=志强')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.patientName', '刘志强');
    }

    public function test_非法状态返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?status=UNKNOWN')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_按机构过滤(): void
    {
        $viewer = User::factory()->create();
        $orgA = $this->makeOrg();
        $orgB = $this->makeOrg();
        $deptA = $this->makeDept($orgA);
        $deptB = $this->makeDept($orgB);

        $patientA = $this->makePatient();
        $this->makeIcuAlert($orgA, $deptA, $patientA, $this->makeAdmission($orgA, $deptA, $patientA));

        $patientB = $this->makePatient();
        $this->makeIcuAlert($orgB, $deptB, $patientB, $this->makeAdmission($orgB, $deptB, $patientB));

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$orgA->id)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1);
    }
}