<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\DepartmentMonitorFixtures;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/departments — 科室运行概况（接口文档 02 §4.2.3）。
 */
class DepartmentMonitorDepartmentsTest extends TestCase
{
    use DatabaseTransactions;
    use DepartmentMonitorFixtures;

    private const URL = '/api/v1/department-monitor/departments';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_按机构返回科室聚合字段完整(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();

        $this->makeBed($org, $dept);
        $this->makeBed($org, $dept);
        $this->makeAdmission($org, $dept, $patient);
        $this->makeWarning($org, $dept, $patient);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.deptId', (string) $dept->id)
            ->assertJsonPath('data.list.0.deptName', $dept->name)
            ->assertJsonPath('data.list.0.totalBeds', 2)
            ->assertJsonPath('data.list.0.occupiedBeds', 1)
            ->assertJsonPath('data.list.0.warningCount', 1)
            ->assertJsonPath('data.list.0.occupancyRate', 0.5);
    }

    public function test_按机构过滤(): void
    {
        $viewer = User::factory()->create();
        $orgA = $this->makeOrg();
        $orgB = $this->makeOrg();
        $this->makeDept($orgA);
        $this->makeDept($orgB);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$orgA->id)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1);
    }

    public function test_关键字匹配科室名称或编码(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $this->makeDept($org, ['name' => '心血管内科一病区', 'code' => 'XNK']);
        $this->makeDept($org, ['name' => '重症医学科']);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id.'&keyword=心血管')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.deptName', '心血管内科一病区');
    }

    public function test_停用科室不出现(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $this->makeDept($org, ['status' => 'ENABLED']);
        $this->makeDept($org, ['status' => 'DISABLED']);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1);
    }

    public function test_无床位时占用率为0(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.list.0.totalBeds', 0)
            ->assertJsonPath('data.list.0.occupiedBeds', 0)
            ->assertJsonPath('data.list.0.warningCount', 0);

        $this->assertEquals(0, $response->json('data.list.0.occupancyRate'));
    }

    public function test_机构不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId=999999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_非法orgId格式返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId=abc')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}