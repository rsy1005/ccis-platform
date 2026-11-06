<?php

namespace Tests\Support;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Models\MonIntervention;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 科室监控用例的数据夹具。
 *
 * 只造业务数据，不建表、不改结构（同 ConsultationFixtures 约定）。
 * mon_icu_alert / mon_intervention 由远程测试库手工建表、无迁移，
 * 此处直接用查询构造器插入，避免 Eloquent 时间戳写不存在的列。
 */
trait DepartmentMonitorFixtures
{
    private int $fixtureSeq = 0;

    protected function makeOrg(array $attributes = []): OrgOrganization
    {
        $seq = ++$this->fixtureSeq;

        return OrgOrganization::query()->create(array_merge([
            'org_code' => 'ORG-MON-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'name' => '监控测试医院'.$seq,
            'type' => 'HOSPITAL',
            'level' => 'COUNTY',
        ], $attributes));
    }

    protected function makeDept(OrgOrganization $org, array $attributes = []): OrgDepartment
    {
        $seq = ++$this->fixtureSeq;

        return OrgDepartment::query()->create(array_merge([
            'org_id' => $org->id,
            'name' => '重症医学科'.$seq,
            'code' => 'D-MON-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'status' => 'ENABLED',
        ], $attributes));
    }

    protected function makePatient(array $attributes = []): PatPatient
    {
        $seq = ++$this->fixtureSeq;

        return PatPatient::query()->create(array_merge([
            'patient_no' => 'PAT-MON-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'name' => '监控患者'.$seq,
            'gender' => 'MALE',
            'age' => 60 + ($seq % 30),
        ], $attributes));
    }

    protected function makeBed(OrgOrganization $org, OrgDepartment $dept, array $attributes = []): Bed
    {
        $seq = ++$this->fixtureSeq;

        return Bed::query()->create(array_merge([
            'bed_no' => 'ICU-MON-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'is_effective' => 1,
            'bed_status' => 'OCCUPIED',
        ], $attributes));
    }

    protected function makeAdmission(
        OrgOrganization $org,
        OrgDepartment $dept,
        PatPatient $patient,
        string $severity = BedAdmission::SEVERITY_STABLE,
        array $attributes = []
    ): BedAdmission {
        $seq = ++$this->fixtureSeq;

        return BedAdmission::query()->create(array_merge([
            'admission_no' => 'ADM-MON-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => 'ICU-MON-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
            'admission_type' => 'INPATIENT',
            'status' => BedAdmission::STATUS_ACTIVE,
            'severity' => $severity,
            'admitted_at' => Carbon::now(),
        ], $attributes));
    }

    protected function makeWarning(
        OrgOrganization $org,
        OrgDepartment $dept,
        PatPatient $patient,
        array $attributes = []
    ): WrnWarning {
        $seq = ++$this->fixtureSeq;

        return WrnWarning::query()->create(array_merge([
            'warning_no' => 'WRN-MON-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'severity' => 'CRITICAL',
            'category' => 'LAB_CRITICAL',
            'warning_name' => '血钾危急值',
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'status' => 'PENDING',
            'triggered_at' => Carbon::now(),
            'source' => 'RULE',
            'version' => 0,
        ], $attributes));
    }

    /**
     * 直接写 mon_icu_alert（无迁移、无 Eloquent 时间戳依赖）。
     *
     * @return int 新记录主键
     */
    protected function makeIcuAlert(
        OrgOrganization $org,
        OrgDepartment $dept,
        PatPatient $patient,
        ?BedAdmission $admission,
        array $attributes = []
    ): int {
        $seq = ++$this->fixtureSeq;

        return (int) DB::table('mon_icu_alert')->insertGetId(array_merge([
            'patient_id' => $patient->id,
            'admission_id' => $admission?->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'alert_item' => 'NEWS 评分≥7-'.$seq,
            'score' => 9.0,
            'status' => 'PENDING',
            'description' => '高危预警',
            'occurred_at' => Carbon::now()->subMinutes($seq),
            'ext_source' => 'LOCAL',
            'created_at' => Carbon::now(),
        ], $attributes));
    }

    protected function makeIntervention(
        OrgOrganization $org,
        OrgDepartment $dept,
        PatPatient $patient,
        ?BedAdmission $admission,
        array $attributes = []
    ): MonIntervention {
        $seq = ++$this->fixtureSeq;

        return MonIntervention::query()->create(array_merge([
            'patient_id' => $patient->id,
            'admission_id' => $admission?->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'prediction' => '病情恶化风险 78%-'.$seq,
            'measure' => '上调氧流量-'.$seq,
            'status' => 'PENDING',
            'predicted_at' => Carbon::now()->subMinutes($seq),
            'version' => 0,
        ], $attributes));
    }
}