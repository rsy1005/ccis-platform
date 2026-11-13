<?php

namespace App\Services\Simhub\Mapper;

use App\Services\Simhub\Support\ExternalGender;
use App\Services\Simhub\Support\SimhubValue;

/**
 * API-04 患者档案 → hip_patient_profile / pat_patient 预填（接口文档 §3.1）。
 *
 * 只做字段转换，不做写库；hip_* 表仅允许同步任务写入，
 * pat_patient 由主系统首次进入业务时按预填值建档。
 */
final class PatientProfileMapper
{
    /**
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>
     */
    public function toProfileRow(array $profile, int $orgId, ?string $syncedAt = null): array
    {
        $genderCode = SimhubValue::string($profile['genderCode'] ?? null);
        $contacts = $this->arrayValue($profile['residentContactInfos'] ?? null);
        $cardInfos = $this->arrayValue($profile['residentMedicalCardInfos'] ?? $profile['residentCardInfos'] ?? null);

        return [
            'org_id' => SimhubValue::intOrNull($profile['orgId'] ?? null) ?? $orgId,
            'org_name' => SimhubValue::string($profile['org'] ?? null),
            'patient_id' => (string) SimhubValue::string($profile['patientId'] ?? null),
            'medical_record_no' => (string) SimhubValue::string($profile['medicalRecordNo'] ?? null),
            'register_time' => SimhubValue::dateTime($profile['registerTime'] ?? null),
            'registrant_id' => SimhubValue::intOrNull($profile['registrantId'] ?? null),
            'registrant' => SimhubValue::string($profile['registrant'] ?? null),
            'status' => SimhubValue::intOrNull($profile['status'] ?? null) ?? 1,
            'feature_param' => $this->arrayValue($profile['featureParam'] ?? null) ?: null,
            'remark' => SimhubValue::string($profile['remark'] ?? null),
            'name' => SimhubValue::string($profile['name'] ?? null),
            'name_pinyin' => SimhubValue::string($profile['namePinyin'] ?? null),
            'gender_code' => $genderCode,
            'gender_name' => ExternalGender::name($genderCode),
            'birth_date' => SimhubValue::date($profile['birthDate'] ?? null),
            'age' => SimhubValue::string($profile['age'] ?? null),
            'id_card_no' => SimhubValue::string($profile['idCardNo'] ?? null),
            'telecom' => SimhubValue::string($profile['telecom'] ?? null),
            'living_status' => SimhubValue::intOrNull($profile['livingStatus'] ?? null),
            'data_version' => SimhubValue::intOrNull($profile['dataVersion'] ?? null),
            'resident_master_index' => $profile,
            'resident_medical_card_infos' => $cardInfos,
            'raw_payload' => $profile,
            'synced_at' => $syncedAt ?? now()->toDateTimeString(),
        ];
    }

    /**
     * 平台患者首次进入业务时的本地主档预填值（§3.1 注意第 2、3 条）。
     *
     * medical_record_no 只读回填；patient_no 由主系统生成，不在此处。
     *
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>
     */
    public function toPatientPrefill(array $profile, int $orgId, ?string $syncedAt = null): array
    {
        $genderCode = SimhubValue::string($profile['genderCode'] ?? null);
        $contacts = $this->arrayValue($profile['residentContactInfos'] ?? null);
        $firstContact = is_array($contacts[0] ?? null) ? $contacts[0] : [];
        $idCardNo = SimhubValue::string($profile['idCardNo'] ?? null);
        $patientId = SimhubValue::string($profile['patientId'] ?? null);

        return [
            'hip_patient_id' => $patientId,
            'medical_record_no' => SimhubValue::string($profile['medicalRecordNo'] ?? null),
            'name' => SimhubValue::string($profile['name'] ?? null),
            'patient_type' => 'FORMAL',
            'gender' => ExternalGender::canonical($genderCode),
            'gender_code' => $genderCode,
            'living_status' => SimhubValue::intOrNull($profile['livingStatus'] ?? null),
            'hip_data_version' => SimhubValue::intOrNull($profile['dataVersion'] ?? null),
            'hip_synced_at' => $syncedAt ?? now()->toDateTimeString(),
            'birth_date' => SimhubValue::date($profile['birthDate'] ?? null),
            'age' => SimhubValue::ageYears($profile['age'] ?? null),
            'age_unit' => 'YEAR',
            'id_card_no' => $idCardNo,
            'id_card_last4' => SimhubValue::last4($idCardNo),
            'phone' => SimhubValue::string($profile['telecom'] ?? null),
            'address' => SimhubValue::string($profile['address'] ?? null),
            'contact_name' => SimhubValue::string($firstContact['name'] ?? null),
            'contact_phone' => SimhubValue::string($firstContact['phone'] ?? null),
            'source' => 'HIS',
            'source_system' => 'WEIYUAN_HIP',
            'source_id' => $patientId,
            'org_id' => SimhubValue::intOrNull($profile['orgId'] ?? null) ?? $orgId,
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function arrayValue(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
