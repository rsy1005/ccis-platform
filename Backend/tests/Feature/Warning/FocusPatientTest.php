<?php

namespace Tests\Feature\Warning;

use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Models\BedAdmission;
use App\Models\EmsEvent;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/warnings/focus-patients（接口文档 02 §4.1.5）。
 */
class FocusPatientTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/warnings/focus-patients';

    public function test_list_returns_latest_warning_admission_and_complaint(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);

        $focusPatient = PatPatient::factory()->create([
            'name' => '张三',
            'gender' => 'MALE',
            'age' => 67,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'source' => 'EXT_120',
            'focus' => true,
        ]);
        WrnWarning::factory()->forPatient($focusPatient->id, $org->id, $dept->id)->create([
            'warning_name' => '血钾危急值',
            'severity' => WarningSeverity::CRITICAL->value,
            'status' => WarningStatus::PENDING->value,
            'triggered_at' => now(),
        ]);
        WrnWarning::factory()->forPatient($focusPatient->id, $org->id, $dept->id)->create([
            'warning_name' => '历史预警',
            'severity' => WarningSeverity::MAJOR->value,
            'status' => WarningStatus::HANDLED->value,
            'triggered_at' => now()->subDay(),
        ]);
        BedAdmission::factory()->create([
            'patient_id' => $focusPatient->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => '03',
            'status' => 'ACTIVE',
        ]);
        EmsEvent::factory()->create([
            'patient_id' => $focusPatient->id,
            'chief_complaint' => '胸闷气促 2 小时',
            'occurred_at' => now(),
        ]);

        $otherPatient = PatPatient::factory()->create([
            'name' => '李四',
            'gender' => 'FEMALE',
            'age' => 52,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'focus' => false,
        ]);
        WrnWarning::factory()->forPatient($otherPatient->id, $org->id, $dept->id)->create([
            'warning_name' => '心率预警',
            'severity' => WarningSeverity::MAJOR->value,
            'status' => WarningStatus::PROCESSING->value,
            'triggered_at' => now()->subMinutes(5),
        ]);

        // 无预警记录的患者不进入重点关注列表
        PatPatient::factory()->create(['name' => '王五']);

        $response = $this->getJson(self::URI, $this->adminHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('data.total', 2);

        $first = $response->json('data.list.0');
        $this->assertSame((string) $focusPatient->id, $first['patientId']);
        $this->assertSame($focusPatient->patient_no, $first['patientNo']);
        $this->assertSame('张三', $first['name']);
        $this->assertSame('MALE', $first['gender']);
        $this->assertSame(67, $first['age']);
        $this->assertSame($org->name, $first['orgName']);
        $this->assertSame($dept->name, $first['deptName']);
        $this->assertSame('03', $first['bedNo']);
        $this->assertSame('胸闷气促 2 小时', $first['complaint']);
        $this->assertSame('EXT_120', $first['source']);
        $this->assertSame('血钾危急值', $first['warningName']);
        $this->assertSame('CRITICAL', $first['severity']);
        $this->assertSame('PENDING', $first['status']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $first['lastTriggeredAt']);
        $this->assertTrue($first['focus']);

        $second = $response->json('data.list.1');
        $this->assertSame('李四', $second['name']);
        $this->assertSame('—', $second['complaint']);
        $this->assertNull($second['bedNo']);
        $this->assertFalse($second['focus']);
    }

    public function test_only_focus_filters_non_focused_patients(): void
    {
        $focused = PatPatient::factory()->create(['focus' => true]);
        WrnWarning::factory()->forPatient($focused->id)->create(['triggered_at' => now()]);
        $normal = PatPatient::factory()->create(['focus' => false]);
        WrnWarning::factory()->forPatient($normal->id)->create(['triggered_at' => now()]);

        $response = $this->getJson(self::URI.'?onlyFocus=true', $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));
        $this->assertSame((string) $focused->id, $response->json('data.list.0.patientId'));
    }

    public function test_status_filter_narrows_patients_and_latest_warning(): void
    {
        $pendingPatient = PatPatient::factory()->create();
        WrnWarning::factory()->forPatient($pendingPatient->id)->create([
            'status' => WarningStatus::PENDING->value,
            'triggered_at' => now(),
        ]);
        $processingPatient = PatPatient::factory()->create();
        WrnWarning::factory()->forPatient($processingPatient->id)->create([
            'status' => WarningStatus::PROCESSING->value,
            'triggered_at' => now(),
        ]);

        $response = $this->getJson(self::URI.'?status=PENDING', $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));
        $this->assertSame((string) $pendingPatient->id, $response->json('data.list.0.patientId'));
    }

    public function test_keyword_matches_patient_name_and_complaint(): void
    {
        $patient = PatPatient::factory()->create(['name' => '张三']);
        WrnWarning::factory()->forPatient($patient->id)->create(['triggered_at' => now()]);
        EmsEvent::factory()->create([
            'patient_id' => $patient->id,
            'chief_complaint' => '胸闷气促 2 小时',
        ]);
        $other = PatPatient::factory()->create(['name' => '李四']);
        WrnWarning::factory()->forPatient($other->id)->create(['triggered_at' => now()]);

        foreach (['张三', '胸闷'] as $keyword) {
            $response = $this->getJson(self::URI.'?keyword='.urlencode($keyword), $this->adminHeaders());
            $response->assertStatus(200);
            $this->assertSame(1, $response->json('data.total'));
            $this->assertSame((string) $patient->id, $response->json('data.list.0.patientId'));
        }
    }

    public function test_invalid_filters_fail_validation(): void
    {
        $response = $this->getJson(self::URI.'?severity=UNKNOWN', $this->adminHeaders());

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson(self::URI)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }
}
