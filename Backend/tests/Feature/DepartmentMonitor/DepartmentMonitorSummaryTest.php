<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Enums\WarningStatus;
use App\Models\BedAdmission;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/summary（接口文档 02 §4.2.1）。
 */
class DepartmentMonitorSummaryTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/v1/department-monitor/summary';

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

    public function test_summary_aggregates_top_metrics(): void
    {
        $org = OrgOrganization::factory()->create(['name' => '华西医院', 'short_name' => '华西']);
        $deptA = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $deptB = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create();

        BedAdmission::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $deptA->id,
            'severity' => BedAdmission::SEVERITY_CRITICAL,
        ]);
        BedAdmission::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $deptA->id,
            'severity' => BedAdmission::SEVERITY_ATTENTION,
        ]);
        BedAdmission::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $deptB->id,
            'severity' => BedAdmission::SEVERITY_STABLE,
        ]);
        // 已出床不计入在床
        BedAdmission::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $deptA->id,
            'status' => BedAdmission::STATUS_DISCHARGED, 'severity' => BedAdmission::SEVERITY_CRITICAL,
        ]);

        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptA->id, '01')
            ->create(['status' => WarningStatus::PENDING->value]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptA->id, '02')
            ->create(['status' => WarningStatus::PROCESSING->value]);
        // 已闭环/已忽略不计入未处理
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptB->id, '03')
            ->create(['status' => WarningStatus::HANDLED->value]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptB->id, '04')
            ->create(['status' => WarningStatus::IGNORED->value]);

        $response = $this->getJson(self::URI, $this->authHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('code', 0);

        $data = $response->json('data');
        $this->assertSame(2, $data['deptCount']);
        $this->assertSame(3, $data['inBedCount']);
        $this->assertSame(2, $data['pendingWarningCount']);

        $this->assertCount(1, $data['orgTags']);
        $this->assertSame((string) $org->id, $data['orgTags'][0]['orgId']);
        $this->assertSame('华西医院', $data['orgTags'][0]['orgName']);
        $this->assertSame('华西', $data['orgTags'][0]['shortName']);

        $cells = collect($data['monitorCells'])->keyBy('key');
        $this->assertSame(['critical', 'attention', 'stable'], array_column($data['monitorCells'], 'key'));
        $this->assertSame(1, $cells['critical']['value']);
        $this->assertSame(1, $cells['attention']['value']);
        $this->assertSame(1, $cells['stable']['value']);
        $this->assertSame('danger', $cells['critical']['tone']);
        $this->assertSame('warning', $cells['attention']['tone']);
        $this->assertSame('success', $cells['stable']['tone']);
    }

    public function test_org_filter_scopes_metrics(): void
    {
        $orgA = OrgOrganization::factory()->create();
        $orgB = OrgOrganization::factory()->create();
        $deptA = OrgDepartment::factory()->create(['org_id' => $orgA->id]);
        $deptB = OrgDepartment::factory()->create(['org_id' => $orgB->id]);
        $patient = PatPatient::factory()->create();

        BedAdmission::factory()->create(['patient_id' => $patient->id, 'org_id' => $orgA->id, 'dept_id' => $deptA->id]);
        BedAdmission::factory()->create(['patient_id' => $patient->id, 'org_id' => $orgB->id, 'dept_id' => $deptB->id]);
        WrnWarning::factory()->forPatient($patient->id, $orgA->id, $deptA->id)->create();
        WrnWarning::factory()->forPatient($patient->id, $orgB->id, $deptB->id)->create();

        $response = $this->getJson(self::URI.'?orgId='.$orgA->id, $this->authHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertSame(1, $data['deptCount']);
        $this->assertSame(1, $data['inBedCount']);
        $this->assertSame(1, $data['pendingWarningCount']);
        $this->assertCount(1, $data['orgTags']);
        $this->assertSame((string) $orgA->id, $data['orgTags'][0]['orgId']);
    }

    public function test_dept_filter_scopes_metrics(): void
    {
        $org = OrgOrganization::factory()->create();
        $deptA = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $deptB = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create();

        BedAdmission::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $deptA->id,
            'severity' => BedAdmission::SEVERITY_CRITICAL,
        ]);
        BedAdmission::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $deptB->id,
            'severity' => BedAdmission::SEVERITY_STABLE,
        ]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptA->id)->create();
        WrnWarning::factory()->forPatient($patient->id, $org->id, $deptB->id)->create();

        $response = $this->getJson(self::URI.'?deptId='.$deptA->id, $this->authHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertSame(1, $data['deptCount']);
        $this->assertSame(1, $data['inBedCount']);
        $this->assertSame(1, $data['pendingWarningCount']);

        $cells = collect($data['monitorCells'])->keyBy('key');
        $this->assertSame(1, $cells['critical']['value']);
        $this->assertSame(0, $cells['stable']['value']);
    }

    public function test_disabled_departments_and_soft_deleted_rows_are_excluded(): void
    {
        $org = OrgOrganization::factory()->create();
        $enabledDept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $disabledDept = OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'DISABLED']);
        $deletedDept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $deletedDept->delete();
        $patient = PatPatient::factory()->create();

        BedAdmission::factory()->create(['patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $enabledDept->id]);
        $deletedAdmission = BedAdmission::factory()->create(['patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $enabledDept->id]);
        $deletedAdmission->delete();

        WrnWarning::factory()->forPatient($patient->id, $org->id, $enabledDept->id)->create();
        $deletedWarning = WrnWarning::factory()->forPatient($patient->id, $org->id, $enabledDept->id)->create();
        $deletedWarning->delete();

        $response = $this->getJson(self::URI, $this->authHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertSame(1, $data['deptCount']);
        $this->assertSame(1, $data['inBedCount']);
        $this->assertSame(1, $data['pendingWarningCount']);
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

    public function test_global_metrics_only_count_enabled_departments(): void
    {
        $org = OrgOrganization::factory()->create();
        OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'ENABLED']);
        $disabledDept = OrgDepartment::factory()->create(['org_id' => $org->id, 'status' => 'DISABLED']);
        $patient = PatPatient::factory()->create();

        BedAdmission::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $disabledDept->id,
        ]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $disabledDept->id)
            ->create(['status' => WarningStatus::PENDING->value]);

        $response = $this->getJson(self::URI, $this->authHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertSame(1, $data['deptCount']);
        $this->assertSame(0, $data['inBedCount']);
        $this->assertSame(0, $data['pendingWarningCount']);
    }
}
