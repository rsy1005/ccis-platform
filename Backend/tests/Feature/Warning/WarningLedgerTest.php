<?php

namespace Tests\Feature\Warning;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/warnings（接口文档 02 §4.1.2）。
 */
class WarningLedgerTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/warnings';

    public function test_list_returns_contract_keys_and_relation_names(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create(['gender' => 'MALE', 'age' => 67]);

        $warning = WrnWarning::factory()
            ->forPatient($patient->id, $org->id, $dept->id, '03')
            ->create([
                'warning_no' => 'WRN-CONTRACT-001',
                'severity' => WarningSeverity::CRITICAL->value,
                'category' => WarningCategory::LAB_CRITICAL->value,
                'status' => WarningStatus::PENDING->value,
                'triggered_at' => now(),
            ]);

        $response = $this->getJson(self::URI, $this->adminHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('data.pageNum', 1);
        $response->assertJsonPath('data.pageSize', 20);
        $response->assertJsonPath('data.total', 1);

        $row = $response->json('data.list.0');
        $this->assertSame((string) $warning->id, $row['id']);
        $this->assertSame('WRN-CONTRACT-001', $row['warningNo']);
        $this->assertSame('CRITICAL', $row['severity']);
        $this->assertSame('LAB_CRITICAL', $row['category']);
        $this->assertSame((string) $patient->id, $row['patientId']);
        $this->assertSame($patient->name, $row['patientName']);
        $this->assertSame('MALE', $row['gender']);
        $this->assertSame(67, $row['age']);
        $this->assertSame($org->name, $row['orgName']);
        $this->assertSame($dept->name, $row['deptName']);
        $this->assertSame('03', $row['bedNo']);
        $this->assertSame('PENDING', $row['status']);
        $this->assertNull($row['handlerName']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $row['triggeredAt']);
        $this->assertNull($row['handledAt']);
        $this->assertSame(0, $row['version']);
    }

    public function test_filters_apply_status_category_severity_and_org_dept(): void
    {
        $orgA = OrgOrganization::factory()->create();
        $orgB = OrgOrganization::factory()->create();
        $deptA = OrgDepartment::factory()->create(['org_id' => $orgA->id]);
        $deptB = OrgDepartment::factory()->create(['org_id' => $orgB->id]);
        $patient = PatPatient::factory()->create();

        $hit = WrnWarning::factory()->forPatient($patient->id, $orgA->id, $deptA->id)->create([
            'status' => WarningStatus::PENDING->value,
            'category' => WarningCategory::LAB_CRITICAL->value,
            'severity' => WarningSeverity::CRITICAL->value,
        ]);
        WrnWarning::factory()->forPatient($patient->id, $orgB->id, $deptB->id)->create([
            'status' => WarningStatus::PROCESSING->value,
            'category' => WarningCategory::VITAL_NEWS->value,
            'severity' => WarningSeverity::MAJOR->value,
        ]);

        $uri = self::URI."?orgId={$orgA->id}&deptId={$deptA->id}&status=PENDING&category=LAB_CRITICAL&severity=CRITICAL";
        $response = $this->getJson($uri, $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));
        $this->assertSame((string) $hit->id, $response->json('data.list.0.id'));
    }

    public function test_keyword_matches_warning_no_name_metric_and_patient_name(): void
    {
        $patient = PatPatient::factory()->create(['name' => '关键字患者']);
        WrnWarning::factory()->forPatient($patient->id)->create([
            'warning_no' => 'KEY-NO-001',
            'warning_name' => '普通预警',
            'trigger_metric' => '血钾',
        ]);
        $other = PatPatient::factory()->create(['name' => '普通患者']);
        WrnWarning::factory()->forPatient($other->id)->create([
            'warning_no' => 'OTHER-002',
            'warning_name' => '关键字预警',
            'trigger_metric' => '心率',
        ]);

        foreach (['KEY-NO-001', '关键字预警', '血钾', '关键字患者'] as $keyword) {
            $response = $this->getJson(self::URI.'?keyword='.urlencode($keyword), $this->adminHeaders());
            $response->assertStatus(200);
            $this->assertSame(1, $response->json('data.total'), "keyword={$keyword} 应命中 1 条");
        }
    }

    public function test_sort_by_triggered_at_and_invalid_sort_falls_back(): void
    {
        $patient = PatPatient::factory()->create();
        WrnWarning::factory()->forPatient($patient->id)->create(['triggered_at' => now()->subMinutes(10)]);
        $newer = WrnWarning::factory()->forPatient($patient->id)->create(['triggered_at' => now()]);

        $asc = $this->getJson(self::URI.'?sortBy=triggeredAt&sortOrder=asc', $this->adminHeaders());
        $asc->assertStatus(200);
        $list = $asc->json('data.list');
        $this->assertSame((string) $newer->id, $list[1]['id']);

        // 未声明的排序字段回落默认（triggeredAt desc）
        $fallback = $this->getJson(self::URI.'?sortBy=password_hash', $this->adminHeaders());
        $fallback->assertStatus(200);
        $this->assertSame((string) $newer->id, $fallback->json('data.list.0.id'));
    }

    public function test_date_range_filter_on_triggered_at(): void
    {
        $patient = PatPatient::factory()->create();
        $today = WrnWarning::factory()->forPatient($patient->id)->create(['triggered_at' => now()]);
        WrnWarning::factory()->forPatient($patient->id)->create(['triggered_at' => now()->subDays(5)]);

        $response = $this->getJson(
            self::URI.'?startDate='.now()->toDateString().'&endDate='.now()->toDateString(),
            $this->adminHeaders()
        );

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));
        $this->assertSame((string) $today->id, $response->json('data.list.0.id'));
    }

    public function test_invalid_filters_and_pagination_fail_validation(): void
    {
        $headers = $this->adminHeaders();

        $this->getJson(self::URI.'?status=NOT_A_STATUS', $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        $this->getJson(self::URI.'?pageSize=101', $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        $this->getJson(self::URI.'?startDate=2026-01-01&endDate=2025-12-31', $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_soft_deleted_warnings_are_excluded(): void
    {
        $warning = WrnWarning::factory()->create();
        $warning->delete();

        $response = $this->getJson(self::URI, $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(0, $response->json('data.total'));
    }
}
