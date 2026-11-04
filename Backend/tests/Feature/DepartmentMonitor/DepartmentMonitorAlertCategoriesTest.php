<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/alert-categories（接口文档 02 §4.2.2）。
 */
class DepartmentMonitorAlertCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/v1/department-monitor/alert-categories';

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

    public function test_invalid_period_is_rejected(): void
    {
        $response = $this->getJson(self::URI.'?period=yearly', $this->authHeaders());

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
    }

    public function test_custom_period_requires_dates(): void
    {
        $response = $this->getJson(self::URI.'?period=custom', $this->authHeaders());

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
    }

    public function test_aggregates_categories_with_note_and_tone(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create(['name' => '张三']);

        // 检验危急值：2 已处置 + 2 待处置（其中 1 条 CRITICAL 待处置）
        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $dept->id,
            'category' => WarningCategory::LAB_CRITICAL->value,
            'status' => WarningStatus::PENDING->value,
            'severity' => WarningSeverity::CRITICAL->value,
            'trigger_metric' => '血钾', 'trigger_value' => '6.8 mmol/L', 'description' => null,
            'triggered_at' => now(),
        ]);
        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $dept->id,
            'category' => WarningCategory::LAB_CRITICAL->value,
            'status' => WarningStatus::PROCESSING->value,
            'severity' => WarningSeverity::MAJOR->value,
            'description' => '去甲肾上腺素泵入中',
            'triggered_at' => now()->subHour(),
        ]);
        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $dept->id,
            'category' => WarningCategory::LAB_CRITICAL->value,
            'status' => WarningStatus::HANDLED->value,
            'severity' => WarningSeverity::CRITICAL->value,
        ]);
        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $dept->id,
            'category' => WarningCategory::LAB_CRITICAL->value,
            'status' => WarningStatus::HANDLED->value,
            'severity' => WarningSeverity::MAJOR->value,
        ]);

        // 血管活性药物：1 待处置，非 CRITICAL，靠 warning_name 出文本
        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $dept->id,
            'category' => WarningCategory::VASOACTIVE->value,
            'status' => WarningStatus::PENDING->value,
            'severity' => WarningSeverity::MAJOR->value,
            'trigger_metric' => '', 'trigger_value' => '', 'description' => null,
            'warning_name' => '血管活性药物预警',
            'triggered_at' => now()->subMinutes(30),
        ]);

        $response = $this->getJson(self::URI, $this->authHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('code', 0);

        $data = $response->json('data');
        $this->assertSame(3, $data['total']);
        $this->assertSame(['LAB_CRITICAL', 'VASOACTIVE', 'VITAL_NEWS'], array_column($data['list'], 'key'));

        $list = collect($data['list'])->keyBy('key');

        $lab = $list['LAB_CRITICAL'];
        $this->assertSame('检验危急值', $lab['name']);
        $this->assertSame(4, $lab['total']);
        $this->assertSame(2, $lab['handled']);
        $this->assertSame(2, $lab['pending']);
        $this->assertSame('danger', $lab['pendingTone']);
        $this->assertSame((string) $patient->id, $lab['note']['patientId']);
        $this->assertSame('张三', $lab['note']['patientName']);
        $this->assertSame('血钾 6.8 mmol/L', $lab['note']['text']);
        $this->assertSame('PENDING', $lab['note']['status']);

        $vaso = $list['VASOACTIVE'];
        $this->assertSame(1, $vaso['total']);
        $this->assertSame(0, $vaso['handled']);
        $this->assertSame(1, $vaso['pending']);
        $this->assertSame('warning', $vaso['pendingTone']);
        $this->assertSame('血管活性药物预警', $vaso['note']['text']);

        $vital = $list['VITAL_NEWS'];
        $this->assertSame(0, $vital['total']);
        $this->assertSame(0, $vital['pending']);
        $this->assertNull($vital['pendingTone']);
        $this->assertNull($vital['note']);
    }

    public function test_org_and_dept_filters_scope_results(): void
    {
        $orgA = OrgOrganization::factory()->create();
        $orgB = OrgOrganization::factory()->create();
        $deptA = OrgDepartment::factory()->create(['org_id' => $orgA->id]);
        $deptB = OrgDepartment::factory()->create(['org_id' => $orgA->id]);
        $patient = PatPatient::factory()->create();

        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $orgA->id, 'dept_id' => $deptA->id,
            'category' => WarningCategory::LAB_CRITICAL->value, 'status' => WarningStatus::PENDING->value,
        ]);
        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $orgB->id, 'dept_id' => $deptB->id,
            'category' => WarningCategory::LAB_CRITICAL->value, 'status' => WarningStatus::PENDING->value,
        ]);

        $byOrg = $this->getJson(self::URI.'?orgId='.$orgA->id, $this->authHeaders())->json('data');
        $this->assertSame(1, collect($byOrg['list'])->firstWhere('key', 'LAB_CRITICAL')['total']);

        $byDept = $this->getJson(self::URI.'?deptId='.$deptB->id, $this->authHeaders())->json('data');
        // deptB 属于 orgA，但上面的记录挂在 orgB（跨机构），此处应查不到
        $this->assertSame(0, collect($byDept['list'])->firstWhere('key', 'LAB_CRITICAL')['total']);
    }

    public function test_period_filters_by_triggered_at(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create();

        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $dept->id,
            'category' => WarningCategory::LAB_CRITICAL->value, 'status' => WarningStatus::PENDING->value,
            'triggered_at' => now()->subDays(10),
        ]);

        // 默认 7d：10 天前的记录不在窗口内
        $default = $this->getJson(self::URI, $this->authHeaders())->json('data');
        $this->assertSame(0, collect($default['list'])->firstWhere('key', 'LAB_CRITICAL')['total']);

        // 30d：10 天前的记录命中
        $wide = $this->getJson(self::URI.'?period=30d', $this->authHeaders())->json('data');
        $this->assertSame(1, collect($wide['list'])->firstWhere('key', 'LAB_CRITICAL')['total']);
    }

    public function test_ignored_and_soft_deleted_are_treated_correctly(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create();

        WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $dept->id,
            'category' => WarningCategory::LAB_CRITICAL->value, 'status' => WarningStatus::IGNORED->value,
        ]);

        $deleted = WrnWarning::factory()->create([
            'patient_id' => $patient->id, 'org_id' => $org->id, 'dept_id' => $dept->id,
            'category' => WarningCategory::LAB_CRITICAL->value, 'status' => WarningStatus::PENDING->value,
        ]);
        $deleted->delete();

        $data = $this->getJson(self::URI, $this->authHeaders())->json('data');
        $lab = collect($data['list'])->firstWhere('key', 'LAB_CRITICAL');

        // IGNORED 计入 total，但软删后仅剩 IGNORED 一条
        $this->assertSame(1, $lab['total']);
        $this->assertSame(0, $lab['handled']);
        $this->assertSame(0, $lab['pending']);
        $this->assertNull($lab['note']);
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
