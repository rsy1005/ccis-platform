<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\Ems\EventAction;
use App\Enums\Ems\EventSource;
use App\Enums\Ems\EventStatus;
use App\Enums\Ems\SyncStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsAmbulance;
use App\Models\EmsDispatchNode;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;
use App\Services\EmergencyDispatch\Support\AmbulanceAvailabilityService;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Services\EmergencyDispatch\Support\DispatchTaskSynchronizer;
use App\Services\EmergencyDispatch\Support\EventTimelineWriter;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 出警处理（POST /api/v1/events/{id}/dispatch）。
 *
 * 面向已接警事件的一键出警：复用或创建调度任务、自动指派可用救护车，
 * 并联动事件、任务、车辆状态；重复调用返回同一任务结果。
 */
class EventDispatchService
{
    public function __construct(
        private readonly AmbulanceAvailabilityService $availability,
        private readonly DispatchTaskSynchronizer $synchronizer,
        private readonly EventTimelineWriter $timeline,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dispatch(int|string $id): array
    {
        return DB::transaction(function () use ($id): array {
            $event = EmsEvent::query()->lockForUpdate()->find($id);

            if ($event === null) {
                throw new BusinessException('急救事件不存在', ResponseCode::DATA_NOT_FOUND);
            }

            $current = EventStatus::from($event->status);
            $task = $this->activeTask($event);

            // 已出车视为重复提交，直接返回当前任务结果
            if ($current === EventStatus::DISPATCHED && $task !== null) {
                return $this->payload($event, $task);
            }

            if ($current !== EventStatus::ACCEPTED) {
                throw new BusinessException('当前状态不允许出警处理', ResponseCode::BUSINESS_STATE_FORBIDDEN);
            }

            $ambulance = $this->assignAmbulance($event, $task);
            $task = $this->ensureTask($event, $task, $ambulance);

            $event->status = EventStatus::DISPATCHED->value;
            $event->version = (int) $event->version + 1;
            $event->updated_by = RequestContext::userId();
            $event->save();

            $this->timeline->record($event, EventAction::DISPATCH->value, $current, EventStatus::DISPATCHED);
            $this->synchronizer->syncWithEvent($event, EventAction::DISPATCH);

            $task->refresh();

            Log::channel('business')->info('急救事件出警处理', [
                'event_id' => $event->id,
                'task_id' => $task->id,
                'ambulance_id' => $ambulance?->id,
            ]);

            return $this->payload($event, $task);
        });
    }

    private function activeTask(EmsEvent $event): ?EmsDispatchTask
    {
        return EmsDispatchTask::query()
            ->where('event_id', $event->id)
            ->whereNotIn('status', [DispatchTaskStatus::COMPLETED->value, DispatchTaskStatus::CANCELLED->value])
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }

    /**
     * 任务已有车辆时沿用；否则自动挑选可用车辆。
     */
    private function assignAmbulance(EmsEvent $event, ?EmsDispatchTask $task): ?EmsAmbulance
    {
        if ($task?->ambulance_id !== null) {
            $ambulance = EmsAmbulance::query()->lockForUpdate()->find($task->ambulance_id);

            if ($ambulance === null) {
                throw new BusinessException('救护车不存在', ResponseCode::DATA_NOT_FOUND);
            }

            return $ambulance;
        }

        return $this->availability->findForDispatch();
    }

    /**
     * 复用待派车任务，没有则新建。
     */
    private function ensureTask(EmsEvent $event, ?EmsDispatchTask $task, ?EmsAmbulance $ambulance): EmsDispatchTask
    {
        if ($task !== null) {
            if ($task->ambulance_id === null) {
                $task->ambulance_id = $ambulance?->id;
                $task->save();
            }

            return $task;
        }

        $now = now();
        $task = EmsDispatchTask::query()->create([
            'task_no' => CodeGenerator::taskNo(),
            'source' => EventSource::MANUAL->value,
            'event_id' => $event->id,
            'patient_id' => $event->patient_id,
            'org_id' => $event->target_org_id,
            'ambulance_id' => $ambulance?->id,
            'status' => DispatchTaskStatus::PENDING->value,
            'call_time' => $event->call_time ?? $now,
            'address' => $event->address,
            'longitude' => $event->longitude,
            'latitude' => $event->latitude,
            'dispatcher_id' => RequestContext::userId(),
            'accepted_at' => $now,
            'sync_status' => SyncStatus::NONE->value,
            'created_by' => RequestContext::userId(),
            'updated_by' => RequestContext::userId(),
        ]);

        EmsDispatchNode::firstOrCreate(
            ['task_id' => $task->id, 'node' => EventAction::ACCEPT->dispatchNode()],
            [
                'occurred_at' => $now,
                'operator_id' => RequestContext::userId(),
                'operator_name' => RequestContext::username(),
            ]
        );

        return $task;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(EmsEvent $event, EmsDispatchTask $task): array
    {
        $ambulance = $task->ambulance;

        return [
            'eventId' => (string) $event->id,
            'eventStatus' => $event->status,
            'taskId' => (string) $task->id,
            'taskNo' => $task->task_no,
            'taskStatus' => $task->status,
            'ambulanceId' => $task->ambulance_id === null ? null : (string) $task->ambulance_id,
            'vehicleCode' => $ambulance?->vehicle_code,
            'plateNo' => $ambulance?->plate_no,
            'dispatchedAt' => $task->dispatched_at?->format('Y-m-d H:i:s'),
        ];
    }
}
