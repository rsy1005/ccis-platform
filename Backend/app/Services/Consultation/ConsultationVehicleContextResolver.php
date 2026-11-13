<?php

namespace App\Services\Consultation;

use App\Enums\Ems\DispatchTaskStatus;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;

/**
 * 救护车一键发起会诊的上下文补全。
 *
 * 救护车端只上报 vehicle_id，事件与患者由服务端按「该车当前进行中的调度任务」反查：
 *   - 任务取 call_time 最新一条，状态口径复用 DispatchTaskStatus::activeValues()；
 *   - 任务未带患者时回落到事件上的 patient_id；
 *   - 查不到任务不算错误，事件与患者都允许为空（救护车时间第一要素）。
 */
class ConsultationVehicleContextResolver
{
    /**
     * @return array{eventId: ?int, patientId: ?int}
     */
    public function resolve(int $vehicleId): array
    {
        $task = EmsDispatchTask::query()
            ->where('ambulance_id', $vehicleId)
            ->whereIn('status', DispatchTaskStatus::activeValues())
            ->orderByDesc('call_time')
            ->orderByDesc('id')
            ->first(['id', 'event_id', 'patient_id']);

        if ($task === null) {
            return ['eventId' => null, 'patientId' => null];
        }

        $eventId = $this->id($task->event_id);
        $patientId = $this->id($task->patient_id);

        if ($patientId === null && $eventId !== null) {
            $patientId = $this->id(EmsEvent::query()->whereKey($eventId)->value('patient_id'));
        }

        return ['eventId' => $eventId, 'patientId' => $patientId];
    }

    private function id(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
