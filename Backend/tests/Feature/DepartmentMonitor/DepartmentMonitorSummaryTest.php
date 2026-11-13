<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\DepartmentMonitorFixtures;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/summary — 科室监控总览（接口文档 02 §4.2.1）。
 */
class DepartmentMonitorSummaryTest extends TestCase
{
    use DatabaseTransactions;
    use DepartmentMonitorFixtures;

    private const URL = '/api/v1/department-monitor/summary';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_按机构统计总览正确(): void
    {
        $viewer = $this->newViewer();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();
        $this->makeAdmission($org, $dept, $patient, 'CRITICAL');
        $this->makeWarning($org, $dept, $patient);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.deptCount', 1)
            ->assertJsonPath('data.inBedCount', 1)
            ->assertJsonPath('data.pendingWarningCount', 1)
            ->assertJsonPath('data.monitorCells.0.key', 'critical')
            ->assertJsonPath('data.monitorCells.0.value', 1)
            ->assertJsonPath('data.monitorCells.1.key', 'attention')
            ->assertJsonPath('data.monitorCells.1.value', 0)
            ->assertJsonPath('data.monitorCells.2.key', 'stable')
            ->assertJsonPath('data.monitorCells.2.value', 0)
            ->assertJsonPath('data.orgTags.0.orgName', $org->name);
    }

    public function test_严重程度分组计数正确(): void
    {
        $viewer = $this->newViewer();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);

        $this->makeAdmission($org, $dept, $this->makePatient(), 'CRITICAL');
        $this->makeAdmission($org, $dept, $this->makePatient(), 'ATTENTION');
        $this->makeAdmission($org, $dept, $this->makePatient(), 'STABLE');

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id)
            ->assertStatus(200)
            ->assertJsonPath('data.inBedCount', 3)
            ->assertJsonPath('data.monitorCells.0.value', 1)
            ->assertJsonPath('data.monitorCells.1.value', 1)
            ->assertJsonPath('data.monitorCells.2.value', 1);
    }

    public function test_按科室过滤(): void
    {
        $viewer = $this->newViewer();
        $org = $this->makeOrg();
        $deptA = $this->makeDept($org);
        $deptB = $this->makeDept($org);

        $this->makeAdmission($org, $deptA, $this->makePatient());
        $this->makeAdmission($org, $deptB, $this->makePatient());

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?deptId='.$deptA->id)
            ->assertStatus(200)
            ->assertJsonPath('data.deptCount', 1)
            ->assertJsonPath('data.inBedCount', 1);
    }

    public function test_机构不存在返回404(): void
    {
        $viewer = $this->newViewer();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId=999999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_科室不存在返回404(): void
    {
        $viewer = $this->newViewer();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?deptId=999999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_科室停用返回404(): void
    {
        $viewer = $this->newViewer();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org, ['status' => 'DISABLED']);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?deptId='.$dept->id)
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_科室不属于所选机构返回422(): void
    {
        $viewer = $this->newViewer();
        $orgA = $this->makeOrg();
        $orgB = $this->makeOrg();
        $deptB = $this->makeDept($orgB);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$orgA->id.'&deptId='.$deptB->id)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_非法orgId格式返回422(): void
    {
        $viewer = $this->newViewer();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId=abc')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    private function newViewer(): User
    {
        return User::factory()->create();
    }
}