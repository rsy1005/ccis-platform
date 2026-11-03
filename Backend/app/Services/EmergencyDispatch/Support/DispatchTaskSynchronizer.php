<?php

namespace App\Services\EmergencyDispatch\Support;

use App\Enums\Ems\AmbulanceStatus;
use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\Ems\EventAction;
use App\Enums\Ems\EventStatus;
use App\Models\EmsAmbulance;
use App\Models\EmsDispatchNode;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;
use App\Support\Context\RequestContext;

/**
 * 事件状态推进时联动调度任务与车辆。
 *
 * 分工：事件状态服务负责事件本身，本类只负责下游联动，
 * 避免一个 Service 同时承担两类实体的状态机。
 */
class DispatchTaskSynchronizer
{
    /**
     * 联动最新进行中任务与车辆状态，并写入任务节点。
     */
    public function syncWithEvent(EmsEvent $event, EventAction $action): void
    {
        $task = $this->activeTask($event->id);

        if ($task === null) {
            return;
        }

        $target = DispatchTaskStatus::fromEventStatus(EventStatus::from($event->status));

        $task->status = $target->value;
        $this->stampTaskTime($task, $action);
        $task->updated_by = RequestContext::userId();
        $task->save();

        $this->writeNode($task, $action);
        $this->syncAmbulance($task, $action);
    }

    private function activeTask(int|string $eventId): ?EmsDispatchTask
    {
        return EmsDispatchTask::query()
            ->where('event_id', $eventId)
            ->whereNotIn('status', [DispatchTaskStatus::COMPLETED->value, DispatchTaskStatus::CANCELLED->value])
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }

    private function stampTaskTime(EmsDispatchTask $task, EventAction $action): void
    {
        $now = now();

        match ($action) {
            EventAction::ACCEPT => $task->accepted_at ??= $now,
            EventAction::DISPATCH => $task->dispatched_at ??= $now,
            EventAction::ARRIVE_SCENE => $task->scene_arrived_at ??= $now,
            EventAction::START_TRANSPORT => $task->transport_started_at ??= $now,
            EventAction::ARRIVE_HOSPITAL => $task->hospital_arrived_at ??= $now,
            EventAction::CLOSE => $task->completed_at ??= $now,
        };
    }

    private function writeNode(EmsDispatchTask $task, EventAction $action): void
    {
        EmsDispatchNode::firstOrCreate(
            [
                'task_id' => $task->id,
                'node' => $action->dispatchNode(),
            ],
            [
                'occurred_at' => now(),
                'operator_id' => RequestContext::userId(),
                'operator_name' => RequestContext::username(),
            ]
        );
    }

    private function syncAmbulance(EmsDispatchTask $task, EventAction $action): void
    {
        if ($task->ambulance_id === null) {
            return;
        }

        $status = match ($action) {
            EventAction::DISPATCH => AmbulanceStatus::DISPATCHED,
            EventAction::ARRIVE_SCENE, EventAction::START_TRANSPORT => AmbulanceStatus::ON_SCENE,
            EventAction::ARRIVE_HOSPITAL => AmbulanceStatus::RETURNING,
            EventAction::CLOSE => AmbulanceStatus::STANDBY,
            EventAction::ACCEPT => null,
        };

        if ($status === null) {
            return;
        }

        $ambulance = EmsAmbulance::query()->lockForUpdate()->find($task->ambulance_id);

        if ($ambulance === null || $ambulance->status === $status->value) {
            return;
        }

        $ambulance->status = $status->value;
        $ambulance->updated_by = RequestContext::userId();
        $ambulance->save();
    }
}
