<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\Ems\EventStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsEvent;
use App\Models\PatPatient;
use App\Models\PatRegistration;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Support\Context\RequestContext;
use App\Support\Security\Masker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 调度患者登记（POST /api/v1/patients）。
 *
 * 患者主档唯一可写例外：只写姓名/性别/年龄/电话/证件/地址等基础信息，
 * 同步生成现场登记单（channel=SCENE），并可绑定急救事件。
 */
class PatientRegisterService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $event = $this->event($data['eventId'] ?? null);
            $now = now();

            $patient = PatPatient::query()->create([
                'patient_no' => CodeGenerator::patientNo(),
                'name' => $data['name'],
                'patient_type' => 'FORMAL',
                'gender' => $data['gender'],
                'age' => $data['age'],
                'age_unit' => $data['ageUnit'],
                'id_card_no' => $data['idCardNo'],
                'id_card_last4' => $this->idCardLast4($data['idCardNo']),
                'phone' => $data['phone'],
                'address' => $data['address'],
                'source' => $data['source'],
                'stage' => 'PENDING',
                'first_visit_at' => $now,
                'version' => 0,
                'created_by' => RequestContext::userId(),
                'updated_by' => RequestContext::userId(),
            ]);

            PatRegistration::query()->create([
                'registration_no' => CodeGenerator::registrationNo(),
                'patient_id' => $patient->id,
                'event_id' => $event?->id,
                'channel' => 'SCENE',
                'status' => 'DRAFT',
                'receiver_org_id' => $event?->target_org_id,
                'version' => 0,
                'created_by' => RequestContext::userId(),
                'updated_by' => RequestContext::userId(),
            ]);

            if ($event !== null) {
                $event->patient_id = $patient->id;
                $event->version = (int) $event->version + 1;
                $event->updated_by = RequestContext::userId();
                $event->save();
            }

            Log::channel('business')->info('调度患者登记', [
                'patient_id' => $patient->id,
                'event_id' => $event?->id,
            ]);

            return [
                'id' => (string) $patient->id,
                'patientNo' => $patient->patient_no,
                'name' => $patient->name,
                'patientType' => $patient->patient_type,
                'gender' => $patient->gender,
                'age' => $patient->age,
                'ageUnit' => $patient->age_unit,
                'phone' => Masker::phone($patient->phone),
                'source' => $patient->source,
                'eventId' => $event === null ? null : (string) $event->id,
                'stage' => $patient->stage,
                'version' => (int) $patient->version,
                'createdAt' => $patient->created_at?->format('Y-m-d H:i:s'),
            ];
        });
    }

    private function event(int|string|null $eventId): ?EmsEvent
    {
        if ($eventId === null) {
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
