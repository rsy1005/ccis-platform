<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Models\PatPatient;
use App\Models\PatRegistration;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 120 患者推送登记（POST /api/v1/registrations/120-push，接口文档 01 §4.4.5）。
 *
 * 按 120 来源记录号（ext_source=120 + ext_id）幂等，重复推送返回已有结果；
 * 120 来源数据只读（readOnly=true）。
 */
class Push120RegistrationService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $sourceId = $data['sourceId'];

            $existing = PatRegistration::query()
                ->where('ext_source', '120')
                ->where('ext_id', $sourceId)
                ->first();

            if ($existing !== null) {
                $patient = PatPatient::query()->findOrFail($existing->patient_id);

                return $this->present($patient, $existing, false);
            }

            $name = trim((string) ($data['name'] ?? '')) !== ''
                ? $data['name']
                : '120患者'.$sourceId;

            $patient = PatPatient::query()->create([
                'patient_no' => CodeGenerator::patientNo(),
                'name' => $name,
                'patient_type' => 'FORMAL',
                'identity_status' => 'FORMAL',
                'gender' => $data['gender'] ?? 'UNKNOWN',
                'age' => $data['age'] ?? null,
                'age_unit' => 'YEAR',
                'source' => 'EXT_120',
                'source_system' => '120',
                'source_id' => $sourceId,
                'stage' => 'PENDING',
                'first_visit_at' => now(),
                'version' => 0,
                'created_by' => RequestContext::userId(),
                'updated_by' => RequestContext::userId(),
            ]);

            $registration = PatRegistration::query()->create([
                'registration_no' => CodeGenerator::registrationNo(),
                'patient_id' => $patient->id,
                'channel' => 'SYNC',
                'status' => 'SUBMITTED',
                'check_status' => 'UNCHECKED',
                'submitted_at' => now(),
                'ext_source' => '120',
                'ext_id' => $sourceId,
                'note' => isset($data['extTaskNo']) && $data['extTaskNo'] !== null
                    ? '120 任务号：'.$data['extTaskNo']
                    : null,
                'version' => 0,
                'created_by' => RequestContext::userId(),
                'updated_by' => RequestContext::userId(),
            ]);

            Log::channel('business')->info('120 患者推送登记', [
                'patient_id' => $patient->id,
                'source_id' => $sourceId,
            ]);

            return $this->present($patient, $registration, true);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PatPatient $patient, PatRegistration $registration, bool $created): array
    {
        return [
            'patientId' => (string) $patient->id,
            'patientNo' => $patient->patient_no,
            'registrationId' => (string) $registration->id,
            'registrationNo' => $registration->registration_no,
            'source' => 'EXT_120',
            'sourceSystem' => '120',
            'sourceId' => $registration->ext_id,
            'created' => $created,
            'readOnly' => true,
            'createdAt' => $registration->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
