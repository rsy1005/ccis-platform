<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;
use App\Models\TrfTransfer;
use App\Services\EmergencyDispatch\Support\EventTimelineWriter;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 事件删除（DELETE /api/v1/events/{id}）。
 *
 * 作废采用软删除并保留审计；有进行中调度任务或进行中关联转诊时返回 409，
 * 不物理删除事件、患者与时间线。
 */
class EventDeleteService
{
    /** 视为已结束的转诊状态 */
    private const FINISHED_TRANSFER_STATUSES = ['COMPLETED', 'REJECTED', 'CANCELLED'];

    public function __construct(private readonly EventTimelineWriter $timeline) {}

    /**
     * @return array{id: string, deleted: bool}
     */
    public function delete(int|string $id): array
    {
        return DB::transaction(function () use ($id): array {
            $event = EmsEvent::query()->lockForUpdate()->find($id);

            if ($event === null) {
                throw new BusinessException('急救事件不存在', ResponseCode::DATA_NOT_FOUND);
            }

            if ($this->hasActiveTask($event)) {
                throw new BusinessException('存在进行中的调度任务，无法作废', ResponseCode::BUSINESS_STATE_FORBIDDEN);
            }

            if ($this->hasActiveTransfer($event)) {
                throw new BusinessException('存在进行中的转诊记录，无法作废', ResponseCode::BUSINESS_STATE_FORBIDDEN);
            }

            $this->timeline->record($event, 'VOID', null, null, '事件作废');

            $event->updated_by = RequestContext::userId();
            $event->save();
            $event->delete();

            Log::channel('business')->info('急救事件作废', [
                'event_id' => $event->id,
                'event_no' => $event->event_no,
            ]);

            return ['id' => (string) $event->id, 'deleted' => true];
        });
    }

    private function hasActiveTask(EmsEvent $event): bool
    {
        return EmsDispatchTask::query()
            ->where('event_id', $event->id)
            ->whereNotIn('status', [DispatchTaskStatus::COMPLETED->value, DispatchTaskStatus::CANCELLED->value])
            ->exists();
    }

    private function hasActiveTransfer(EmsEvent $event): bool
    {
        return TrfTransfer::query()
            ->where('source_event_id', $event->id)
            ->whereNotIn('status', self::FINISHED_TRANSFER_STATUSES)
            ->exists();
    }
}
