<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\Ems\EventStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsEvent;
use App\Models\PatPatient;
use App\Models\PatRegistration;
use App\Models\PatTempNoSeq;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Support\Context\RequestContext;
use App\Support\Security\Masker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 现场登记建档（POST /api/v1/registrations，接口文档 01 §4.4.2）。
 *
 * 只写患者主档基础信息：不写症状、病史、体征、NEWS；
 * 临时患者编号由系统生成（差异清单 05），identity_status=PENDING；
 * 同一证件号/手机号+姓名重复建档返回既有患者，不新建。
 */
class SceneRegistrationService
{
    public function __construct(
        private readonly TempNoService $tempNoService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $event = $this->event($data['eventId'] ?? null);
            $patientType = ($data['patientType'] ?? '') ?: 'FORMAL';

            // 查重：证件号精确匹配，或姓名+手机号同时匹配
            $existing = $this->findDuplicate($data);
            if ($existing !== null) {
                $registration = $this->createRegistration($existing, $event, 'SCENE');

                return $this->present($existing, $registration, false);
            }

            $tempNoReassigned = false;

            if ($patientType === 'TEMP') {
                $assigned = $this->tempNoService->assign($data['tempNo'] ?? null, 0);
                $tempNo = $assigned['tempNo'];
                $tempNoReassigned = $assigned['reassigned'];
                $name = trim((string) ($data['name'] ?? '')) !== ''
                    ? $data['name']
                    : '无名氏'.substr($tempNo, -4);
                $identityStatus = 'PENDING';
            } else {
                if (trim((string) ($data['name'] ?? '')) === '') {
                    throw new BusinessException('正式患者姓名不能为空', ResponseCode::BUSINESS_ERROR);
                }

                $tempNo = null;
                $name = $data['name'];
                $identityStatus = 'FORMAL';
            }

            $patient = PatPatient::query()->create([
                'patient_no' => CodeGenerator::patientNo(),
                'temp_no' => $tempNo,
                'name' => $name,
                'patient_type' => $patientType,
                'identity_status' => $identityStatus,
                'gender' => $data['gender'] ?? 'UNKNOWN',
                'age' => $data['age'] ?? null,
                'age_unit' => $data['ageUnit'] ?? 'YEAR',
                'id_card_no' => $data['idCardNo'] ?? null,
                'id_card_last4' => $this->idCardLast4($data['idCardNo'] ?? null),
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'contact_name' => $data['contactName'] ?? null,
                'contact_phone' => $data['contactPhone'] ?? null,
                'source' => $data['source'] ?? 'MANUAL',
                'stage' => 'PENDING',
                'first_visit_at' => now(),
                'version' => 0,
                'created_by' => RequestContext::userId(),
                'updated_by' => RequestContext::userId(),
            ]);

            if ($tempNo !== null) {
                // 占用记录回填患者 ID
                PatTempNoSeq::query()->where('temp_no', $tempNo)->update(['patient_id' => $patient->id]);
            }

            $registration = $this->createRegistration($patient, $event, 'SCENE');

            if ($event !== null) {
                $event->patient_id = $patient->id;
                $event->version = (int) $event->version + 1;
                $event->updated_by = RequestContext::userId();
                $event->save();
            }

            Log::channel('business')->info('现场登记建档', [
                'patient_id' => $patient->id,
                'patient_type' => $patientType,
                'event_id' => $event?->id,
            ]);

            return $this->present($patient, $registration, $tempNoReassigned);
        });
    }

    private function createRegistration(PatPatient $patient, ?EmsEvent $event, string $channel): PatRegistration
    {
        return PatRegistration::query()->create([
            'registration_no' => CodeGenerator::registrationNo(),
            'patient_id' => $patient->id,
            'event_id' => $event?->id,
            'channel' => $channel,
            'status' => 'DRAFT',
            'check_status' => 'UNCHECKED',
            'receiver_org_id' => $event?->target_org_id,
            'version' => 0,
            'created_by' => RequestContext::userId(),
            'updated_by' => RequestContext::userId(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PatPatient $patient, PatRegistration $registration, bool $tempNoReassigned): array
    {
        $data = [
            'id' => (string) $patient->id,
            'patientNo' => $patient->patient_no,
            'tempNo' => $patient->temp_no,
            'identityStatus' => $patient->identity_status,
            'name' => $patient->name,
            'patientType' => $patient->patient_type,
            'gender' => $patient->gender,
            'age' => $patient->age,
            'ageUnit' => $patient->age_unit,
            'phone' => Masker::phone($patient->phone),
            'source' => $patient->source,
            'eventId' => $registration->event_id === null ? null : (string) $registration->event_id,
            'stage' => $patient->stage,
            'version' => (int) $patient->version,
            'createdAt' => $patient->created_at?->format('Y-m-d H:i:s'),
            'registration' => [
                'id' => (string) $registration->id,
                'registrationNo' => $registration->registration_no,
                'channel' => $registration->channel,
                'status' => $registration->status,
                'checkStatus' => $registration->check_status,
            ],
        ];

        if ($tempNoReassigned) {
            $data['tempNoReassigned'] = true;
        }

        return $data;
    }

    /**
     * 查重：证件号一致，或姓名+手机号一致（未删除患者）。
     */
    private function findDuplicate(array $data): ?PatPatient
    {
        $idCardNo = trim((string) ($data['idCardNo'] ?? ''));

        if ($idCardNo !== '') {
            $patient = PatPatient::query()->where('id_card_no', $idCardNo)->first();

            if ($patient !== null) {
                return $patient;
            }
        }

        $name = trim((string) ($data['name'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($name !== '' && $phone !== '') {
            return PatPatient::query()->where('name', $name)->where('phone', $phone)->first();
        }

        return null;
    }

    private function event(int|string|null $eventId): ?EmsEvent
    {
        if ($eventId === null || $eventId === '') {
            return null;
        }

        $event = EmsEvent::query()->lockForUpdate()->find($eventId);

        if ($event === null) {
            throw new BusinessException('绑定的急救事件不存在', ResponseCode::DATA_NOT_FOUND);
        }

        if ($event->status === EventStatus::CLOSED->value) {
            throw new BusinessException('事件已关闭，无法绑定患者', ResponseCode::BUSINESS_STATE_FORBIDDEN);
        }

        return $event;
    }

    private function idCardLast4(?string $idCardNo): ?string
    {
        $value = trim((string) $idCardNo);

        return $value === '' ? null : mb_substr($value, -4);
    }
}
