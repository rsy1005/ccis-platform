<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/icu-alerts（接口文档 02 §4.2.4）。
 *
 * 本轮只覆盖统一作用域解析的异常分支；列表聚合依赖 mon_icu_alert，
 * 该表未纳入 database/migrations，测试库如未预置则 200 分支另行验证。
 */
class DepartmentMonitorIcuAlertsTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/v1/department-monitor/icu-alerts';

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson(self::URI);

        $response->assertStatus(401);
        $response->assertJsonPath('code', 20001);
    }

    public function test_unknown_org_is_rejected(): void
    {
        $response = $this->getJson(self::URI.'?orgId=999999', $this->authHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }

    public function test_unknown_dept_is_rejected(): void
    {
        $response = $this->getJson(self::URI.'?deptId=999999', $this->authHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }

    public function test_disabled_dept_is_rejected(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'DISABLED']);

        $response = $this->getJson(self::URI.'?deptId='.$dept->id, $this->authHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }

    public function test_dept_must_belong_to_selected_org(): void
    {
        $orgA = OrgOrganization::factory()->create();
        $orgB = OrgOrganization::factory()->create();
        $deptB = OrgDepartment::factory()->create(['org_id' => $orgB->id]);

        $response = $this->getJson(
            self::URI.'?orgId='.$orgA->id.'&deptId='.$deptB->id,
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
    }
}
