<?php

namespace Tests\Feature\Warning;

use App\Enums\DeviceCollectionStatus;
use App\Enums\DeviceType;
use App\Enums\WarningStatus;
use App\Models\DevDevice;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/warnings/departments（接口文档 02 §4.2.1）
 * GET /api/v1/warnings/departments/{dept}/detail（§4.2.2）
 * GET /api/v1/warnings/departments/{dept}/cameras（§4.2.3）。
 */
class WarningDepartmentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_departments_aggregates_counts_by_department(): void
    {
        $org = OrgOrganization::factory()->create();
        $deptA = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $deptB = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create();

        // 科室 A：待处置（24h 内）+ 已闭环
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptA->id)->create([
            'status' => WarningStatus::PENDING->value,
            'triggered_at' => now(),
        ]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptA->id)->create([
            'status' => WarningStatus::HANDLED->value,
            'triggered_at' => now(),
        ]);
        // 科室 B：处理中 + 超时待处置（触发超 24h 未结束）
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptB->id)->create([
            'status' => WarningStatus::PROCESSING->value,
            'triggered_at' => now(),
        ]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptB->id)->create([
            'status' => WarningStatus::PENDING->value,
            'triggered_at' => now()->subHours(30),
        ]);

        $response = $this->getJson('/api/v1/warnings/departments', $this->adminHeaders());

        $response->assertStatus(200);
        $rows = $response->json('data');
        $this->assertCount(2, $rows);

        // 按预警总数倒序：科室 A（2 条）在前
        $this->assertSame(2, $rows[0]['total']);
        $this->assertSame((string) $deptA->id, $rows[0]['deptId']);
        $this->assertSame($deptA->name, $rows[0]['deptName']);
        $this->assertSame(1, $rows[0]['pending']);
        $this->assertSame(0, $rows[0]['processing']);
        $this->assertSame(1, $rows[0]['closed']);
        $this->assertSame(0, $rows[0]['overdue']);

        $this->assertSame(2, $rows[1]['total']);
        $this->assertSame((string) $deptB->id, $rows[1]['deptId']);
        $this->assertSame(1, $rows[1]['processing']);
        $this->assertSame(1, $rows[1]['overdue']);
    }

    public function test_department_detail_returns_contract_rows_and_filters(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create(['name' => '科室明细患者']);

        $hit = WrnWarning::factory()->forPatient($patient->id, $org->id, $dept->id, '03')->create([
            'warning_name' => '血钾危急值',
            'trigger_metric' => '血钾',
            'status' => WarningStatus::PENDING->value,
            'triggered_at' => now(),
        ]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $dept->id)->create([
            'status' => WarningStatus::HANDLED->value,
            'triggered_at' => now(),
        ]);

        $uri = "/api/v1/warnings/departments/{$dept->id}/detail?status=PENDING&pageSize=1";
        $response = $this->getJson($uri, $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));
        $this->assertSame((string) $dept->id, $response->json('data.deptId'));
        $this->assertSame($dept->name, $response->json('data.deptName'));

        $row = $response->json('data.list.0');
        $this->assertSame((string) $hit->id, $row['id']);
        $this->assertSame('PENDING', $row['status']);
        $this->assertSame((string) $dept->id, $row['deptId']);
        $this->assertSame('血钾', $row['triggerMetric']);
        $this->assertSame('科室明细患者', $row['patientName']);
    }

    public function test_department_detail_keyword_filters_by_warning_and_patient(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create(['name' => '关键字命中患者']);

        WrnWarning::factory()->forPatient($patient->id, $org->id, $dept->id)->create([
            'warning_name' => '普通预警',
        ]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $dept->id)->create([
            'warning_name' => '关键字预警',
        ]);

        $uri = "/api/v1/warnings/departments/{$dept->id}/detail?keyword=".urlencode('关键字');
        $response = $this->getJson($uri, $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));
    }

    public function test_department_detail_validates_status_and_dept(): void
    {
        $dept = OrgDepartment::factory()->create();

        $this->getJson("/api/v1/warnings/departments/{$dept->id}/detail?status=NOT_A_STATUS", $this->adminHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        // {dept} 非数字走路由 404
        $this->getJson('/api/v1/warnings/departments/abc/detail', $this->adminHeaders())
            ->assertStatus(404);
    }

    public function test_department_cameras_returns_camera_only_with_stream_fields(): void
    {
        $dept = OrgDepartment::factory()->create();

        $online = DevDevice::factory()->camera()->create([
            'dept_id' => $dept->id,
            'collection_status' => DeviceCollectionStatus::COLLECTING,
        ]);
        DevDevice::factory()->camera()->create([
            'dept_id' => $dept->id,
            'collection_status' => DeviceCollectionStatus::STOPPED,
        ]);
        // 非摄像头设备不进清单
        DevDevice::factory()->create([
            'dept_id' => $dept->id,
            'device_type' => DeviceType::MONITOR,
        ]);

        $response = $this->getJson("/api/v1/warnings/departments/{$dept->id}/cameras", $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame((string) $dept->id, $response->json('data.deptId'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $response->json('data.updatedAt'));

        $cameras = $response->json('data.cameras');
        $this->assertCount(2, $cameras);

        $first = $cameras[0];
        $this->assertSame($online->device_code, $first['cameraId']);
        $this->assertSame($online->name, $first['cameraName']);
        $this->assertTrue($first['online']);
        $this->assertSame($online->stream_url, $first['playUrl']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $first['expireAt']);

        $this->assertFalse($cameras[1]['online']);
    }

    public function test_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/warnings/departments')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);

        $this->getJson('/api/v1/warnings/departments/1/cameras')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }
}
