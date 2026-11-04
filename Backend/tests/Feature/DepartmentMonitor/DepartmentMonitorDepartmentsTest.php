<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Enums\WarningStatus;
use App\Models\Bed;
use App\Models\BedAdmission;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/departments（接口文档 02 §4.2.3）。
 */
class DepartmentMonitorDepartmentsTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/v1/department-monitor/departments';

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson(self::URI);

        $response->assertStatus(401);
        $response->assertJsonPath('code', 20001);
    }

    public function test_invalid_org_id_is_rejected(): void
    {
        $response = $this->getJson(self::URI.'?orgId=abc', $this->authHeaders());

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
    }

    public function test_lists_departments_with_bed_and_warning_aggregation(): void
    {
        $org = OrgOrganization::factory()->create();
        $deptA = OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'ENABLED', 'name' => '重症医学科']);
        $deptB = OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'ENABLED', 'name' => '急诊科']);
        $patient = PatPatient::factory()->create();

        // deptA：3 张有效床位 + 1 张失效床位
        Bed::factory()->count(3)->create(['dept_id' => $deptA->id, 'org_id' => $org->id, 'is_effective' => 1]);
        Bed::factory()->create(['dept_id' => $deptA->id, 'org_id' => $org->id, 'is_effective' => 0]);

        // deptA：2 条在床记录
        BedAdmission::factory()->count(2)->create([
            'dept_id' => $deptA->id, 'org_id' => $org->id, 'patient_id' => $patient->id, 'status' => 'ACTIVE',
        ]);

        // deptA：1 待处置 + 1 已闭环（已闭环不计入 warningCount）
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptA->id)
            ->create(['status' => WarningStatus::PENDING->value]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptA->id)
            ->create(['status' => WarningStatus::HANDLED->value]);

        $response = $this->getJson(self::URI, $this->authHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('code', 0);

        $data = $response->json('data');
        $this->assertSame(2, $data['total']);

        $list = collect($data['list'])->keyBy('deptName');

        $a = $list['重症医学科'];
        $this->assertSame((string) $deptA->id, $a['deptId']);
        $this->assertSame(3, $a['totalBeds']);
        $this->assertSame(2, $a['occupiedBeds']);
        $this->assertSame(1, $a['warningCount']);
        $this->assertEqualsWithDelta(2 / 3, $a['occupancyRate'], 0.0001);

        $b = $list['急诊科'];
        $this->assertSame(0, $b['totalBeds']);
        $this->assertSame(0, $b['occupiedBeds']);
        $this->assertSame(0, $b['warningCount']);
        $this->assertEqualsWithDelta(0.0, $b['occupancyRate'], 0.0001);
    }

    public function test_org_filter_scopes_list(): void
    {
        $orgA = OrgOrganization::factory()->create();
        $orgB = OrgOrganization::factory()->create();
        OrgDepartment::factory()->create(['org_id' => $orgA->id, 'status' => 'ENABLED', 'name' => '甲科室']);
        OrgDepartment::factory()->create(['org_id' => $orgB->id, 'status' => 'ENABLED', 'name' => '乙科室']);

        $response = $this->getJson(self::URI.'?orgId='.$orgA->id, $this->authHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertSame(1, $data['total']);
        $this->assertSame('甲科室', $data['list'][0]['deptName']);
    }

    public function test_keyword_filters_by_name_or_code(): void
    {
        $org = OrgOrganization::factory()->create();
        OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'ENABLED', 'name' => '重症医学科', 'code' => 'D1001']);
        OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'ENABLED', 'name' => '急诊科', 'code' => 'D2002']);

        $byName = $this->getJson(self::URI.'?keyword=重症', $this->authHeaders())->json('data');
        $this->assertSame(1, $byName['total']);
        $this->assertSame('重症医学科', $byName['list'][0]['deptName']);

        $byCode = $this->getJson(self::URI.'?keyword=D2002', $this->authHeaders())->json('data');
        $this->assertSame(1, $byCode['total']);
        $this->assertSame('急诊科', $byCode['list'][0]['deptName']);
    }

    public function test_pagination_returns_requested_page(): void
    {
        $org = OrgOrganization::factory()->create();
        OrgDepartment::factory()->count(3)->create(['org_id' => $org->id, 'status' => 'ENABLED']);

        $response = $this->getJson(self::URI.'?pageSize=2&pageNum=2', $this->authHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertSame(3, $data['total']);
        $this->assertSame(2, $data['pageSize']);
        $this->assertSame(2, $data['pageNum']);
        $this->assertCount(1, $data['list']);
    }

    public function test_disabled_departments_are_excluded(): void
    {
        $org = OrgOrganization::factory()->create();
        $enabled = OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'ENABLED', 'name' => '开启科室']);
        OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'DISABLED', 'name' => '停用科室']);

        $data = $this->getJson(self::URI, $this->authHeaders())->json('data');

        $this->assertSame(1, $data['total']);
        $this->assertSame('开启科室', $data['list'][0]['deptName']);
    }

    public function test_unknown_org_is_rejected(): void
    {
        $response = $this->getJson(self::URI.'?orgId=999999', $this->authHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }
}
