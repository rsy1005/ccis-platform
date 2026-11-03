<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\Ems\EventAction;
use App\Enums\Ems\EventStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;
use App\Services\EmergencyDispatch\Support\DispatchTaskSynchronizer;
use App\Services\EmergencyDispatch\Support\EventTimelineWriter;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 事件状态推进（POST /api/v1/events/{id}/status）。
 *
 * 只接受动作码，由状态机校验来源状态；重复动作幂等，
 * 非法流转返回 409，并联动调度任务、车辆状态与时间线。
 */
class EventStatusService
{
    public function __construct(
        private readonly EventTimelineWriter $timeline,
        private readonly DispatchTaskSynchronizer $synchronizer,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function advance(int|string $id, EventAction $action, ?int $version = null): array
    {
        return DB::transaction(function () use ($id, $action, $version): array {
            $event = EmsEvent::query()->lockForUpdate()->find($id);

            if ($event === null) {
                throw new BusinessException('急救事件不存在', ResponseCode::DATA_NOT_FOUND);
            }

            if ($version !== null && $version !== (int) $event->version) {
                throw new BusinessException('数据已被他人修改，请刷新后重试', ResponseCode::DATA_VERSION_CONFLICT);
            }

            $current = EventStatus::from($event->status);

            // 重复动作直接返回当前结果，不再写时间线与节点
            if ($current === $action->targetStatus()) {
                return $this->payload($event, $action);
            }

            if (! $action->allowedFrom($current)) {
                throw new BusinessException(
                    sprintf('当前状态「%s」不允许执行「%s」', $current->label(), $action->label()),
                    ResponseCode::BUSINESS_STATE_FORBIDDEN
                );
            }

            $event->status = $action->targetStatus()->value;
            $this->stampEventTime($event, $action);
            $event->version = (int) $event->version + 1;
            $event->updated_by = RequestContext::userId();
            $event->save();

            $this->timeline->record($event, $action->value, $current, $action->targetStatus());
            $this->synchronizer->syncWithEvent($event, $action);

            Log::channel('business')->info('急救事件状态推进', [
                'event_id' => $event->id,
                'event_no' => $event->event_no,
                'action' => $action->value,
                'from' => $current->value,
                'to' => $event->status,
            ]);

            return $this->payload($event, $action);
        });
    }

    private function stampEventTime(EmsEvent $event, EventAction $action): void
    {
        $now = now();

        match ($action) {
            EventAction::ARRIVE_HOSPITAL => $event->hospital_arrived_at ??= $now,
            EventAction::CLOSE => $event->closed_at ??= $now,
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(EmsEvent $event, EventAction $action): array
    {
        return [
            'id' => (string) $event->id,
            'eventNo' => $event->event_no,
            'action' => $action->value,
            'status' => $event->status,
            'dispatchedAt' => $action === EventAction::DISPATCH
                ? $this->dispatchedAt($event)
                : null,
            'version' => (int) $event->version,
            'updatedAt' => $event->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function dispatchedAt(EmsEvent $event): ?string
    {
        return EmsDispatchTask::query()
            ->where('event_id', $event->id)
            ->whereNotNull('dispatched_at')
            ->orderByDesc('id')
            ->first()
            ?->dispatched_at
            ?->format('Y-m-d H:i:s');
    }
}
