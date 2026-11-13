<?php

namespace App\Services\Simhub\Mapper;

use App\Services\Simhub\Support\ExternalGender;
use App\Services\Simhub\Support\SimhubValue;

/**
 * API-05 就诊记录 → hip_encounter（接口文档 §3.2）。
 *
 * 幂等键 healthcare_record_no；patientId 统一按字符串存，
 * 不因接口另一处是 Long 而做数值转换。
 */
final class EncounterMapper
{
    /**
     * @param  array<string, mixed>  $encounter
     * @return array<string, mixed>
     */
    public function toRow(array $encounter, int $orgId, ?string $syncedAt = null): array
    {
        $diagnoses = $this->diagnoses($encounter);
        $mainDiagnosis = $this->mainDiagnosis($diagnoses);
        $genderRaw = $encounter['gender'] ?? $encounter['genderCode'] ?? null;

        return [
            'org_id' => SimhubValue::intOrNull($encounter['orgId'] ?? null) ?? $orgId,
            'healthcare_record_id' => SimhubValue::intOrNull($encounter['healthcareRecordId'] ?? null) ?? 0,
            'healthcare_record_no' => (string) SimhubValue::string($encounter['healthcareRecordNo'] ?? null),
            'patient_id' => SimhubValue::string($encounter['patientId'] ?? null), // 接口 Long 也按字符串存
            'patient_name' => SimhubValue::string($encounter['patientName'] ?? null),
            'pinyin' => SimhubValue::string($encounter['pinyin'] ?? null),
            'nation' => SimhubValue::string($encounter['nation'] ?? null),
            'id_card_no' => SimhubValue::string($encounter['idCardNo'] ?? null),
            'healthcare_record_times' => SimhubValue::intOrNull($encounter['healthcareRecordTimes'] ?? null),
            'hospitalization_number' => SimhubValue::intOrNull($encounter['hospitalizationNumber'] ?? null),
            'medical_record_no' => SimhubValue::string($encounter['medicalRecordNo'] ?? null),
            'gender' => ExternalGender::fromMixed($genderRaw),
            'gender_code' => SimhubValue::string($encounter['genderCode'] ?? $genderRaw),
            'age' => SimhubValue::string($encounter['age'] ?? null),
            'address' => SimhubValue::string($encounter['address'] ?? null),
            'birthday' => SimhubValue::dateTime($encounter['birthday'] ?? $encounter['birthDate'] ?? null),
            'phone' => SimhubValue::string($encounter['phone'] ?? null),
            'area_id' => SimhubValue::intOrNull($encounter['areaId'] ?? null),
            'area_name' => SimhubValue::string($encounter['areaName'] ?? null),
            'room_id' => SimhubValue::intOrNull($encounter['roomId'] ?? null),
            'room_number' => SimhubValue::string($encounter['roomNumber'] ?? null),
            'bed_id' => SimhubValue::intOrNull($encounter['bedId'] ?? null),
            'bed_number' => SimhubValue::string($encounter['bedNumber'] ?? null),
            'nursing_level' => SimhubValue::string($encounter['nursingLevel'] ?? null),
            'encounter_time' => SimhubValue::dateTime($encounter['encounterTime'] ?? null),
            'start_time' => SimhubValue::dateTime($encounter['startTime'] ?? null),
            'pre_out_hospital_date' => SimhubValue::dateTime($encounter['preOutHospitalDate'] ?? null),
            'out_hospital_settle_date' => SimhubValue::dateTime($encounter['outHospitalSettleDate'] ?? null),
            'diagnosis_code' => $this->joinDiagnosisCodes($diagnoses),
            'diagnosis_name' => $this->joinDiagnosisNames($diagnoses)
                ?? SimhubValue::string($encounter['diagnosisName'] ?? null),
            'main_diagnosis_code' => SimhubValue::string($mainDiagnosis['diagnosisCode'] ?? $mainDiagnosis['code'] ?? null),
            'main_diagnosis_name' => SimhubValue::string($mainDiagnosis['diagnosisName'] ?? $mainDiagnosis['name'] ?? null)
                ?? SimhubValue::string($encounter['mainDiagnosisName'] ?? null),
            'healthcare_record_status' => SimhubValue::string($encounter['healthcareRecordStatus'] ?? null),
            'healthcare_type' => SimhubValue::string($encounter['healthcareType'] ?? null),
            'dept_id' => SimhubValue::intOrNull($encounter['deptId'] ?? null),
            'dept_name' => SimhubValue::string($encounter['deptName'] ?? null),
            'doctor_id' => SimhubValue::intOrNull($encounter['doctorId'] ?? null),
            'doctor_name' => SimhubValue::string($encounter['doctorName'] ?? null),
            'cost_category_code' => SimhubValue::string($encounter['costCategoryCode'] ?? null),
            'cost_category_name' => SimhubValue::string($encounter['costCategoryName'] ?? null),
            'diagnosis_list' => $diagnoses ?: null,
            'resident_contact_infos' => $this->arrayOrNull($encounter['residentContactInfos'] ?? null),
            'medical_record_data_list' => $this->arrayOrNull($encounter['medicalRecordDataList'] ?? null),
            'raw_payload' => $encounter,
            'synced_at' => $syncedAt ?? now()->toDateTimeString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $encounter
     * @return array<int, array<string, mixed>>
     */
    private function diagnoses(array $encounter): array
    {
        $list = $encounter['diagnosisList'] ?? null;

        if (! is_array($list)) {
            return [];
        }

        return array_values(array_filter($list, static fn (mixed $item): bool => is_array($item)));
    }

    /**
     * 主诊断标识 isMainDiagnosis=1；没有标识时返回空数组。
     *
     * @param  array<int, array<string, mixed>>  $diagnoses
     * @return array<string, mixed>
     */
    private function mainDiagnosis(array $diagnoses): array
    {
        foreach ($diagnoses as $diagnosis) {
            if (SimhubValue::intOrNull($diagnosis['isMainDiagnosis'] ?? null) === 1) {
                return $diagnosis;
            }
        }

        return [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $diagnoses
     */
    private function joinDiagnosisNames(array $diagnoses): ?string
    {
        $names = [];

        foreach ($diagnoses as $diagnosis) {
            $name = SimhubValue::string($diagnosis['diagnosisName'] ?? $diagnosis['name'] ?? null);

            if ($name !== null) {
                $names[] = $name;
            }
        }

        return $names === [] ? null : implode('、', $names);
    }

    /**
     * @param  array<int, array<string, mixed>>  $diagnoses
     */
    private function joinDiagnosisCodes(array $diagnoses): ?string
    {
        $codes = [];

        foreach ($diagnoses as $diagnosis) {
            $code = SimhubValue::string($diagnosis['diagnosisCode'] ?? $diagnosis['code'] ?? null);

            if ($code !== null) {
                $codes[] = $code;
            }
        }

        return $codes === [] ? null : implode(',', $codes);
    }

    /**
     * @return array<int|string, mixed>|null
     */
    private function arrayOrNull(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }
}
