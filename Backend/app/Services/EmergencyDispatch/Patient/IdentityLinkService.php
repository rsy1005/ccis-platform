<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\BizTimeline;
use App\Models\CstConsultation;
use App\Models\ClinVital;
use App\Models\HipPatientProfile;
use App\Models\PatIdentityLink;
use App\Models\PatPatient;
use App\Models\TrfHandoverItem;
use App\Models\TrfTransfer;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 临时患者与正式档案的身份关联（接口文档 01 §4.4.19~4.4.21）。
 *
 * 只追加不改写：更正 = 原记录置 CORRECTED + 新建 ACTIVE；
 * 关联后临时患者身份字段转只读；affectedRecords 返回受影响记录统计。
 */
class IdentityLinkService
{
    public function link(array $data): array
    {
        return DB::transaction(function () use ($data) {
            /** @var PatPatient $patient */
            $patient = PatPatient::query()->lockForUpdate()->find($data['patientId']);

            if ($patient === null) {
                throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
            }

            if ($patient->patient_type !== 'TEMP') {
                throw new BusinessException('仅临时患者可调用本接口', ResponseCode::DATA_VALIDATION_FAILED);
            }

            if ($patient->identity_status === 'LINKED') {
                throw new BusinessException('已存在生效关联，请先更正', ResponseCode::BUSINESS_STATE_FORBIDDEN);
            }

            $this->assertVersion($patient, (int) $data['version']);

            $formal = $this->formalPatientFor($data['hipPatientId']);

            $link = PatIdentityLink::query()->create([
                'direction' => 'TEMP_TO_FORMAL',
                'temp_patient_id' => $patient->id,
                'temp_no' => $patient->temp_no,
                'temp_name' => $patient->name,
                'formal_patient_id' => $formal->id,
                'formal_patient_no' => $formal->patient_no,
                'formal_name' => $formal->name,
                'hip_patient_id' => $data['hipPatientId'],
                'medical_record_no' => $data['medicalRecordNo'] ?? null,
                'healthcare_record_no' => $data['healthcareRecordNo'] ?? null,
                'status' => PatIdentityLink::STATUS_ACTIVE,
                'confirm_note' => $data['confirmNote'] ?? null,
                'linked_at' => now(),
                'linked_by' => RequestContext::userId(),
                'linked_by_name' => RequestContext::username(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $patient->identity_status = 'LINKED';
            $patient->linked_patient_id = $formal->id;
            $patient->version = (int) $patient->version + 1;
            $patient->updated_by = RequestContext::userId();
            $patient->save();

            $this->timeline($patient->id, 'IDENTITY_LINK', '确认身份关联', [
                'link_id' => $link->id,
                'hip_patient_id' => $data['hipPatientId'],
            ]);

            Log::channel('business')->info('确认身份关联', [
                'patient_id' => $patient->id,
                'link_id' => $link->id,
            ]);

            return $this->presentResult($patient, $formal, $link, '身份关联已确认');
        });
    }

    /**
     * 关联记录查询（4.4.20）。
     *
     * 正式患者也可查：返回以该患者为临时档案或为关联目标的全部关联。
     *
     * @return array<string, mixed>
     */
    public function records(int|string $patientId): array
    {
        /** @var PatPatient $patient */
        $patient = PatPatient::query()->find($patientId);

        if ($patient === null) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $links = PatIdentityLink::query()
            ->where(fn ($q) => $q
                ->where('temp_patient_id', $patient->id)
                ->orWhere('formal_patient_id', $patient->id))
            ->orderByDesc('linked_at')
            ->orderByDesc('id')
            ->get();

        /** @var PatIdentityLink|null $current */
        $current = $links->firstWhere('status', PatIdentityLink::STATUS_ACTIVE);

        return [
            'patientId' => (string) $patient->id,
            'total' => $links->count(),
            'current' => $current === null ? null : $this->presentLink($current),
            'history' => $links
                ->reject(fn (PatIdentityLink $link) => $link->id === $current?->id)
                ->map(fn (PatIdentityLink $link) => $this->presentLink($link))
                ->values(),
        ];
    }

    /**
     * 更正关联（4.4.21）。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function correct(array $data): array
    {
        return DB::transaction(function () use ($data) {
            /** @var PatPatient $patient */
            $patient = PatPatient::query()->lockForUpdate()->find($data['patientId']);

            if ($patient === null) {
                throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
            }

            $this->assertVersion($patient, (int) $data['version']);

            /** @var PatIdentityLink|null $old */
            $old = PatIdentityLink::query()->lockForUpdate()->find($data['linkId']);

            if ($old === null || $old->temp_patient_id !== (int) $patient->id) {
                throw new BusinessException('关联记录不存在', ResponseCode::DATA_NOT_FOUND);
            }

            if ($old->status !== PatIdentityLink::STATUS_ACTIVE) {
                throw new BusinessException('仅生效中的关联可更正', ResponseCode::BUSINESS_STATE_FORBIDDEN);
            }

            if ($old->hip_patient_id === $data['hipPatientId']) {
                throw new BusinessException('新关联与当前关联一致，无需更正', ResponseCode::BUSINESS_ERROR);
            }

            $formal = $this->formalPatientFor($data['hipPatientId']);

            $old->status = PatIdentityLink::STATUS_CORRECTED;
            $old->reason = $data['reason'];
            $old->corrected_at = now();
            $old->updated_at = now();
            $old->save();

            $link = PatIdentityLink::query()->create([
                'direction' => 'TEMP_TO_FORMAL',
                'temp_patient_id' => $patient->id,
                'temp_no' => $patient->temp_no,
                'temp_name' => $patient->name,
                'formal_patient_id' => $formal->id,
                'formal_patient_no' => $formal->patient_no,
                'formal_name' => $formal->name,
                'hip_patient_id' => $data['hipPatientId'],
                'medical_record_no' => $old->medical_record_no,
                'healthcare_record_no' => $old->healthcare_record_no,
                'status' => PatIdentityLink::STATUS_ACTIVE,
                'reason' => $data['reason'],
                'linked_at' => now(),
                'linked_by' => RequestContext::userId(),
                'linked_by_name' => RequestContext::username(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $patient->linked_patient_id = $formal->id;
            $patient->version = (int) $patient->version + 1;
            $patient->updated_by = RequestContext::userId();
            $patient->save();

            $this->timeline($patient->id, 'IDENTITY_CORRECT', '更正身份关联', [
                'old_link_id' => $old->id,
                'new_link_id' => $link->id,
                'reason' => $data['reason'],
            ]);

            Log::channel('business')->info('更正身份关联', [
                'patient_id' => $patient->id,
                'old_link_id' => $old->id,
                'new_link_id' => $link->id,
            ]);

            return $this->presentResult($patient, $formal, $link, '关联已更正', $old);
        });
    }

    /**
     * 平台正式患者必须存在且有效（本地镜像为准）；
     * 同时确保本地有对应正式患者档案（无则按镜像补建）。
     */
    private function formalPatientFor(string $hipPatientId): PatPatient
    {
        /** @var HipPatientProfile|null $profile */
        $profile = HipPatientProfile::query()
            ->where('patient_id', $hipPatientId)
            ->first();

        if ($profile === null || (int) $profile->status !== 1) {
            throw new BusinessException('正式患者不存在或已注销，请核对后重试', ResponseCode::DATA_VALIDATION_FAILED);
        }

        return PatPatient::query()
            ->where('hip_patient_id', $hipPatientId)
            ->where('patient_type', 'FORMAL')
            ->first() ?? $this->createFormalPatient($profile);
    }

    private function createFormalPatient(HipPatientProfile $profile): PatPatient
    {
        $idCardNo = $profile->id_card_no;
        $gender = strtoupper(trim((string) $profile->gender_code));

        return PatPatient::query()->create([
            'patient_no' => CodeGenerator::patientNo(),
            'hip_patient_id' => (string) $profile->patient_id,
            'medical_record_no' => $profile->medical_record_no,
            'name' => $profile->name ?? '未知',
            'patient_type' => 'FORMAL',
            'identity_status' => 'FORMAL',
            'gender' => in_array($gender, ['1', 'M', 'MALE'], true) ? 'MALE'
                : (in_array($gender, ['2', 'F', 'FEMALE'], true) ? 'FEMALE' : 'UNKNOWN'),
            'age' => $profile->age !== null ? (int) $profile->age : null,
            'age_unit' => 'YEAR',
            'id_card_no' => $idCardNo,
            'id_card_last4' => $idCardNo !== null && $idCardNo !== '' ? mb_substr($idCardNo, -4) : null,
            'phone' => $profile->telecom,
            'source' => 'HIS',
            'stage' => 'PENDING',
            'first_visit_at' => now(),
            'version' => 0,
            'created_by' => RequestContext::userId(),
            'updated_by' => RequestContext::userId(),
        ]);
    }

    private function assertVersion(PatPatient $patient, int $version): void
    {
        if ($version !== (int) $patient->version) {
            throw new BusinessException('数据已被他人修改，请刷新后重试', ResponseCode::DATA_VERSION_CONFLICT);
        }
    }

    /**
     * @return array{vitals: int, consultations: int, transfers: int, handovers: int}
     */
    private function affectedRecords(int $patientId): array
    {
        return [
            'vitals' => ClinVital::query()->where('patient_id', $patientId)->count(),
            'consultations' => CstConsultation::query()->where('patient_id', $patientId)->count(),
            'transfers' => TrfTransfer::query()->where('patient_id', $patientId)->count(),
            'handovers' => TrfHandoverItem::query()
                ->whereIn('transfer_id', TrfTransfer::query()->select('id')->where('patient_id', $patientId))
                ->count(),
        ];
    }

    /**
     * 4.4.19 / 4.4.21 响应组装。
     *
     * @param  PatIdentityLink|null  $oldLink  更正场景下的被更正原关联（4.4.21）
     * @return array<string, mixed>
     */
    private function presentResult(
        PatPatient $patient,
        PatPatient $formal,
        PatIdentityLink $link,
        string $message,
        ?PatIdentityLink $oldLink = null
    ): array {
        $affected = $this->affectedRecords((int) $patient->id);
        $affected['total'] = array_sum($affected);

        $data = [
            'patientId' => (string) $patient->id,
            'tempNo' => $patient->temp_no,
            'tempName' => $link->temp_name,
            'identityStatus' => $patient->identity_status,
            'version' => (int) $patient->version,
            'linkedPatient' => $this->presentFormal($formal, $link),
            'linkId' => (string) $link->id,
            'linkedAt' => $link->linked_at?->format('Y-m-d H:i:s'),
            'linkedByName' => $link->linked_by_name,
            'linkedBy' => [
                'userId' => $link->linked_by === null ? null : (string) $link->linked_by,
                'name' => $link->linked_by_name,
            ],
            'affectedRecords' => $affected,
            'message' => $message,
        ];

        if ($oldLink !== null) {
            // 4.4.21 更正关联：原关联 ID / 新关联 ID / 更正时间 / 操作人
            $data['correctedLinkId'] = (string) $oldLink->id;
            $data['newLinkId'] = (string) $link->id;
            $data['correctedAt'] = $oldLink->corrected_at?->format('Y-m-d H:i:s');
            $data['operatorName'] = RequestContext::username();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function timeline(int $patientId, string $action, string $title, array $detail): void
    {
        BizTimeline::query()->create([
            'owner_type' => 'PATIENT',
            'owner_id' => $patientId,
            'patient_id' => $patientId,
            'action' => $action,
            'content' => $title.'：'.json_encode($detail, JSON_UNESCAPED_UNICODE),
            'operator_id' => RequestContext::userId(),
            'operator_name' => RequestContext::username(),
            'occurred_at' => now(),
            'created_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentFormal(PatPatient $formal, PatIdentityLink $link): array
    {
        return [
            'patientId' => (string) $formal->id,
            'patientNo' => $formal->patient_no,
            'name' => $formal->name,
            'hipPatientId' => $link->hip_patient_id,
            'medicalRecordNo' => $link->medical_record_no,
            'healthcareRecordNo' => $link->healthcare_record_no,
        ];
    }

    /**
     * 4.4.20 关联记录条目（current / history 共用）。
     *
     * @return array<string, mixed>
     */
    private function presentLink(PatIdentityLink $link): array
    {
        return [
            'id' => (string) $link->id,
            'linkId' => (string) $link->id,
            'status' => $link->status,
            'direction' => $link->direction,
            'tempPatientId' => $link->temp_patient_id === null ? null : (string) $link->temp_patient_id,
            'tempNo' => $link->temp_no,
            'tempName' => $link->temp_name,
            'formalPatientId' => $link->formal_patient_id === null ? null : (string) $link->formal_patient_id,
            'formalPatientNo' => $link->formal_patient_no,
            'formalName' => $link->formal_name,
            'hipPatientId' => $link->hip_patient_id,
            'medicalRecordNo' => $link->medical_record_no,
            'healthcareRecordNo' => $link->healthcare_record_no,
            'confirmNote' => $link->confirm_note,
            'reason' => $link->reason,
            'linkedAt' => $link->linked_at?->format('Y-m-d H:i:s'),
            'linkedByName' => $link->linked_by_name,
            'operatorName' => $link->linked_by_name,
            'correctedAt' => $link->corrected_at?->format('Y-m-d H:i:s'),
            'formalPatient' => [
                'patientId' => $link->formal_patient_id === null ? null : (string) $link->formal_patient_id,
                'patientNo' => $link->formal_patient_no,
                'name' => $link->formal_name,
                'hipPatientId' => $link->hip_patient_id,
                'medicalRecordNo' => $link->medical_record_no,
                'healthcareRecordNo' => $link->healthcare_record_no,
            ],
            'linkedBy' => [
                'userId' => $link->linked_by === null ? null : (string) $link->linked_by,
                'name' => $link->linked_by_name,
            ],
        ];
    }
}
