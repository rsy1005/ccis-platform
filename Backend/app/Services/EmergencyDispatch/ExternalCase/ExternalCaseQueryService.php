<?php

namespace App\Services\EmergencyDispatch\ExternalCase;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsEvent;
use App\Models\PatPatient;

/**
 * 120 推送病例查询（GET /api/v1/dispatch/external-cases）。
 *
 * 按 120 任务号或患者主键查询，只读；数据标记 sourceSystem=120、readOnly=true，
 * 不提供修改/删除。
 */
class ExternalCaseQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function show(?string $extTaskNo, int|string|null $patientId): array
    {
        $event = $this->findEvent($extTaskNo, $patientId);

        if ($event === null) {
            throw new BusinessException('120 推送病例不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $patient = $event->patient ?? $this->findPatient($patientId);

        return [
            'id' => (string) $event->id,
            'extTaskNo' => $event->ext_task_no,
            'patientId' => $event->patient_id === null ? null : (string) $event->patient_id,
            'patientName' => $patient?->name,
            'gender' => $patient?->gender,
            'age' => $patient?->age,
            'chiefComplaint' => $event->chief_complaint,
            'callTime' => $event->call_time?->format('Y-m-d H:i:s'),
            'address' => $event->address,
            'sourceSystem' => '120',
            'syncedAt' => $event->synced_at?->format('Y-m-d H:i:s')
                ?? $patient?->hip_synced_at?->format('Y-m-d H:i:s'),
            'readOnly' => true,
        ];
    }

    private function findEvent(?string $extTaskNo, int|string|null $patientId): ?EmsEvent
    {
        $query = EmsEvent::query()->with('patient');

        if ($extTaskNo !== null) {
            return $query->where('ext_task_no', $extTaskNo)->orderByDesc('id')->first();
        }

        if ($patientId !== null) {
            return $query->where('patient_id', $patientId)->orderByDesc('id')->first();
        }

        return null;
    }

    private function findPatient(int|string|null $patientId): ?PatPatient
    {
        return $patientId === null ? null : PatPatient::query()->find($patientId);
    }
}
