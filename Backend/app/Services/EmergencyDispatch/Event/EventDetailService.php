<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsEvent;

/**
 * 急救事件详情查询（GET /api/v1/events/{id}）。
 *
 * 患者临床摘要只读（来自 HIS/EMR/120），标记 sourceSystem / syncedAt / readOnly，
 * 不提供编辑入口；最新调度任务只取最新一条，避免历史改派干扰。
 */
class EventDetailService
{
    /**
     * @return array<string, mixed>
     */
    public function detail(int|string $id): array
    {
        $event = EmsEvent::query()
            ->with(['patient', 'latestDispatchTask.ambulance'])
            ->find($id);

        if ($event === null) {
            throw new BusinessException('急救事件不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $task = $event->latestDispatchTask;
        $ambulance = $task?->ambulance;

        return [
            'id' => (string) $event->id,
            'eventNo' => $event->event_no,
            'status' => $event->status,
            'riskLevel' => $event->risk_level,
            'triageLevel' => $event->triage_level,
            'chiefComplaint' => $event->chief_complaint,
            'address' => $event->address,
            'callTime' => $event->call_time?->format('Y-m-d H:i:s'),
            'occurredAt' => $event->occurred_at?->format('Y-m-d H:i:s'),
            'targetOrgId' => $event->target_org_id === null ? null : (string) $event->target_org_id,
            'targetDeptId' => $event->target_dept_id === null ? null : (string) $event->target_dept_id,
            'patientId' => $event->patient_id === null ? null : (string) $event->patient_id,
            'version' => (int) $event->version,
            'updatedAt' => $event->updated_at?->format('Y-m-d H:i:s'),
            'patient' => $event->patient === null ? null : [
                'id' => (string) $event->patient->id,
                'patientNo' => $event->patient->patient_no,
                'name' => $event->patient->name,
                'gender' => $event->patient->gender,
                'age' => $event->patient->age,
                'stage' => $event->patient->stage,
                'sourceSystem' => $event->patient->source_system ?: $event->patient->source,
                'syncedAt' => $event->patient->hip_synced_at?->format('Y-m-d H:i:s'),
                'readOnly' => true,
            ],
            'latestDispatchTask' => $task === null ? null : [
                'id' => (string) $task->id,
                'taskNo' => $task->task_no,
                'extTaskNo' => $task->ext_task_no,
                'status' => $task->status,
                'ambulanceId' => $task->ambulance_id === null ? null : (string) $task->ambulance_id,
                'dispatchedAt' => $task->dispatched_at?->format('Y-m-d H:i:s'),
            ],
            'ambulance' => $ambulance === null ? null : [
                'id' => (string) $ambulance->id,
                'vehicleCode' => $ambulance->vehicle_code,
                'plateNo' => $ambulance->plate_no,
                'status' => $ambulance->status,
                'lastLocation' => [
                    'longitude' => $ambulance->last_location_lng,
                    'latitude' => $ambulance->last_location_lat,
                    'locatedAt' => $ambulance->last_located_at?->format('Y-m-d H:i:s'),
                ],
            ],
        ];
    }
}
