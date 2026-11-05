<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\HipEncounter;
use App\Models\HipPatientProfile;
use App\Models\PatPatient;
use App\Support\Query\LikePattern;
use App\Support\Security\Masker;
use Illuminate\Support\Collection;

/**
 * 正式档案候选查询（GET /api/v1/patients/{patientId}/identity-candidates，
 * 接口文档 01 §4.4.18）。
 *
 * 检索优先级 medicalRecordNo > visitNo > idCardNo > keyword；
 * 平台主档以本地镜像（hip_patient_profile / hip_encounter）为准，不实时调平台；
 * 同时返回与临时患者的匹配/冲突字段，供人工确认。
 */
class IdentityCandidateService
{
    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function candidates(int|string $patientId, array $query): array
    {
        /** @var PatPatient $patient */
        $patient = PatPatient::query()->find($patientId);

        if ($patient === null) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $searchedBy = $this->searchedBy($query);
        if ($searchedBy === null) {
            throw new BusinessException('keyword / medicalRecordNo / visitNo / idCardNo 至少传一个', ResponseCode::BUSINESS_ERROR);
        }

        $profiles = $this->search($query)->limit(20)->get();

        // 各候选患者的最新一次就诊
        $encounterMap = HipEncounter::query()
            ->whereIn('patient_id', $profiles->pluck('patient_id'))
            ->orderBy('encounter_time', 'desc')
            ->get()
            ->groupBy('patient_id');

        $candidates = $profiles
            ->map(fn (HipPatientProfile $profile) => $this->presentCandidate(
                $profile,
                $encounterMap->get($profile->patient_id)?->first(),
                $patient
            ))
            ->values();

        return [
            'patientId' => (string) $patient->id,
            'patientName' => $patient->name,
            'idCardLast4' => $patient->id_card_last4,
            'total' => $candidates->count(),
            'searchedBy' => $searchedBy,
            'list' => $candidates,
            'missingReason' => $candidates->isEmpty() ? 'NOT_FOUND' : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function searchedBy(array $query): ?string
    {
        foreach (['medicalRecordNo', 'visitNo', 'idCardNo', 'keyword'] as $key) {
            $value = trim((string) ($query[$key] ?? ''));

            if ($value !== '') {
                return $key;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function search(array $query)
    {
        $medicalRecordNo = trim((string) ($query['medicalRecordNo'] ?? ''));
        $visitNo = trim((string) ($query['visitNo'] ?? ''));
        $idCardNo = trim((string) ($query['idCardNo'] ?? ''));
        $keyword = trim((string) ($query['keyword'] ?? ''));

        if ($medicalRecordNo !== '') {
            return HipPatientProfile::query()->where('medical_record_no', $medicalRecordNo);
        }

        if ($visitNo !== '') {
            $patientIds = HipEncounter::query()
                ->select('patient_id')
                ->where('healthcare_record_no', $visitNo);

            return HipPatientProfile::query()->whereIn('patient_id', $patientIds);
        }

        if ($idCardNo !== '') {
            return HipPatientProfile::query()->where('id_card_no', $idCardNo);
        }

        $pattern = LikePattern::contains($keyword);

        return HipPatientProfile::query()->where(function ($q) use ($keyword, $pattern) {
            $q->where('name', 'like', $pattern)
                ->orWhere('medical_record_no', 'like', $pattern)
                ->orWhere('patient_id', $keyword);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function presentCandidate(HipPatientProfile $profile, ?HipEncounter $encounter, PatPatient $patient): array
    {
        $matched = [];
        $conflicts = [];

        $formalGender = $this->normalizeGender($profile->gender_code, $profile->gender_name);
        $formalAge = $profile->age !== null ? (int) $profile->age : null;
        $formalIdLast4 = $profile->id_card_no !== null && $profile->id_card_no !== ''
            ? mb_substr($profile->id_card_no, -4)
            : null;

        if ($profile->name !== null) {
            $this->compare($matched, $conflicts, 'name', $patient->name, $profile->name);
        }

        if ($formalGender !== null) {
            $this->compare($matched, $conflicts, 'gender', $patient->gender, $formalGender);
        }

        if ($formalAge !== null && $patient->age !== null) {
            $this->compare($matched, $conflicts, 'age', (int) $patient->age, $formalAge);
        }

        if ($formalIdLast4 !== null && $patient->id_card_last4 !== null) {
            $this->compare($matched, $conflicts, 'idCardLast4', $patient->id_card_last4, $formalIdLast4);
        }

        return [
            'hipPatientId' => (string) $profile->patient_id,
            'name' => $profile->name,
            'gender' => $formalGender ?? 'UNKNOWN',
            'age' => $formalAge,
            'idCardNo' => Masker::idCard($profile->id_card_no),
            'idCardLast4' => $formalIdLast4,
            'phone' => $profile->telecom !== null ? Masker::phone($profile->telecom) : null,
            'medicalRecordNo' => $profile->medical_record_no,
            'patientStatus' => (int) $profile->status === 1 ? 'ACTIVE' : 'INACTIVE',
            'currentEncounter' => $encounter === null ? null : [
                'healthcareRecordNo' => $encounter->healthcare_record_no,
                'healthcareType' => $encounter->healthcare_type,
                'encounterTime' => $encounter->encounter_time?->format('Y-m-d H:i:s'),
                'admittedAt' => $encounter->encounter_time?->format('Y-m-d H:i:s'),
                'deptName' => $encounter->dept_name,
                'doctorName' => $encounter->doctor_name,
                'mainDiagnosisName' => $encounter->main_diagnosis_name,
            ],
            'matchedFields' => $matched,
            'conflictFields' => array_column($conflicts, 'field'),
            'conflicts' => $conflicts,
        ];
    }

    /**
     * 记录字段匹配/冲突。
     *
     * @param  array<int, string>  $matched
     * @param  array<int, array{field: string, tempValue: mixed, formalValue: mixed}>  $conflicts
     */
    private function compare(array &$matched, array &$conflicts, string $field, mixed $tempValue, mixed $formalValue): void
    {
        if ($tempValue === $formalValue) {
            $matched[] = $field;

            return;
        }

        $conflicts[] = [
            'field' => $field,
            'tempValue' => $tempValue,
            'formalValue' => $formalValue,
        ];
    }

    private function normalizeGender(?string $code, ?string $name): ?string
    {
        $value = strtoupper(trim((string) $code));

        if (in_array($value, ['1', 'M', 'MALE'], true)) {
            return 'MALE';
        }

        if (in_array($value, ['2', 'F', 'FEMALE'], true)) {
            return 'FEMALE';
        }

        return str_contains((string) $name, '男') ? 'MALE'
            : (str_contains((string) $name, '女') ? 'FEMALE' : null);
    }
}
