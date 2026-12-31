<?php

namespace Tests\Feature\Warning;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Models\BedAdmission;
use App\Models\BizTimeline;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/warnings/overview（接口文档 02 §4.1.1）。
 */
class WarningOverviewTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/warnings/overview';

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson(self::URI);

        $response->assertStatus(401);
        $response->assertJsonPath('code', 20001);
    }

    public function test_overview_aggregates_current_period(): void
    {
        $org = OrgOrganization::factory()->create();
        $deptA = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $deptB = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create();

        $criticalPending = WrnWarning::factory()
            ->forPatient($patient->id, $org->id, $deptA->id, '03')
            ->create([
                'severity' => WarningSeverity::CRITICAL->value,
                'category' => WarningCategory::LAB_CRITICAL->value,
                'status' => WarningStatus::PENDING->value,
                'triggered_at' => now(),
            ]);

        $processing = WrnWarning::factory()
            ->forPatient($patient->id, $org->id, $deptA->id, '03')
            ->create([
                'severity' => WarningSeverity::MAJOR->value,
                'category' => WarningCategory::VITAL_NEWS->value,
                'status' => WarningStatus::PROCESSING->value,
                'triggered_at' => now(),
            ]);

        WrnWarning::factory()
            ->forPatient($patient->id, $org->id, $deptB->id, '05')
            ->create([
                'severity' => WarningSeverity::MAJOR->value,
                'category' => WarningCategory::LAB_CRITICAL->value,
                'status' => WarningStatus::HANDLED->value,
                'triggered_at' => now(),
                'handled_at' => now(),
            ]);

        // 上一个等长周期内的预警，用于环比
        WrnWarning::factory()
            ->forPatient($patient->id, $org->id, $deptA->id, '03')
            ->create([
                'severity' => WarningSeverity::CRITICAL->value,
                'status' => WarningStatus::PENDING->value,
                'triggered_at' => now()->subDays(10),
            ]);

        BedAdmission::factory()->create([
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $deptA->id,
            'status' => 'ACTIVE',
        ]);
        BedAdmission::factory()->create([
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $deptB->id,
            'status' => 'ACTIVE',
        ]);
        BedAdmission::factory()->create([
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $deptA->id,
            'status' => 'DISCHARGED',
        ]);

        BizTimeline::factory()->create([
            'owner_type' => 'WARNING',
            'owner_id' => $processing->id,
            'action' => 'ACKNOWLEDGE',
            'occurred_at' => now(),
        ]);

        $response = $this->getJson(self::URI.'?period=7d', $this->adminHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('code', 0);
        $response->assertJsonPath('data.periodLabel', '近 7 天');

        $data = $response->json('data');

        $this->assertSame(3, $data['kpis']['total']);
        $this->assertSame(1, $data['kpis']['critical']);
        $this->assertSame(1, $data['kpis']['pending']);
        $this->assertSame(0.33, $data['kpis']['handledRate']);
        $this->assertSame(2, $data['kpis']['delta']['total']);
        $this->assertSame(0, $data['kpis']['delta']['critical']);
        $this->assertSame(0, $data['kpis']['delta']['pending']);

        $today = collect($data['trend'])->firstWhere('date', now()->toDateString());
        $this->assertSame(3, $today['total']);
        $this->assertSame(1, $today['critical']);
        $this->assertSame(1, $today['handled']);
        $this->assertCount(7, $data['trend']);

        $this->assertSame((string) $deptA->id, $data['departmentDistribution'][0]['deptId']);
        $this->assertSame($deptA->name, $data['departmentDistribution'][0]['deptName']);
        $this->assertSame(2, $data['departmentDistribution'][0]['total']);
        $this->assertSame(1, $data['departmentDistribution'][0]['pending']);
        $this->assertSame(1, $data['departmentDistribution'][0]['critical']);

        $this->assertSame(2, $data['screening']['monitoredCount']);
        $this->assertSame(3, $data['screening']['triggeredCount']);
        $this->assertSame(2, $data['screening']['confirmedCount']);
        $this->assertSame(
            [
                ['category' => 'LAB_CRITICAL', 'count' => 2],
                ['category' => 'VITAL_NEWS', 'count' => 1],
            ],
            $data['screening']['categoryHits']
        );

        $this->assertSame(
            ['triggered' => 3, 'acknowledged' => 1, 'processing' => 1, 'closed' => 1],
            $data['closureFunnel']
        );
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
            $data['updatedAt']
        );

        $this->assertNotNull($criticalPending->id);
    }

    public function test_severity_filter_applies_to_kpis_but_not_screening_triggered_count(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create();

        WrnWarning::factory()->forPatient($patient->id, $org->id, $dept->id)->create([
            'severity' => WarningSeverity::CRITICAL->value,
            'status' => WarningStatus::PENDING->value,
            'triggered_at' => now(),
        ]);
        WrnWarning::factory()->forPatient($patient->id, $org->id, $dept->id)->create([
            'severity' => WarningSeverity::MAJOR->value,
            'status' => WarningStatus::PROCESSING->value,
            'triggered_at' => now(),
        ]);

        $response = $this->getJson(self::URI.'?severity=critical&period=7d', $this->adminHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertSame(1, $data['kpis']['total']);
        $this->assertSame(1, $data['kpis']['critical']);
        $this->assertSame(2, $data['screening']['triggeredCount']);
        $this->assertSame(0, $data['screening']['confirmedCount']);
        $this->assertSame([['category' => 'LAB_CRITICAL', 'count' => 1]], $data['screening']['categoryHits']);
    }

    public function test_custom_period_requires_dates_and_limits_span(): void
    {
        $headers = $this->adminHeaders();

        $missing = $this->getJson(self::URI.'?period=custom', $headers);
        $missing->assertStatus(422);
        $missing->assertJsonPath('code', 10001);

        $tooLong = $this->getJson(self::URI.'?period=custom&startDate=2020-01-01&endDate=2021-12-31', $headers);
        $tooLong->assertStatus(422);
        $tooLong->assertJsonPath('code', 10001);
        $tooLong->assertJsonPath('msg', '统计跨度不能超过 366 天');
    }

    public function test_empty_overview_returns_zero_metrics(): void
    {
        $response = $this->getJson(self::URI, $this->adminHeaders());

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertSame(0, $data['kpis']['total']);
        $this->assertSame(0, $data['kpis']['handledRate']);
        $this->assertSame(0, $data['screening']['monitoredCount']);
        $this->assertSame([], $data['screening']['categoryHits']);
        $this->assertSame(
            ['triggered' => 0, 'acknowledged' => 0, 'processing' => 0, 'closed' => 0],
            $data['closureFunnel']
        );
        $this->assertCount(7, $data['trend']);
    }
}
