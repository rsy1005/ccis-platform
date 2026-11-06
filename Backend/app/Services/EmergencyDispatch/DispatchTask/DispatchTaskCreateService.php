<?php

namespace App\Services\EmergencyDispatch\DispatchTask;

use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\Ems\EventAction;
use App\Enums\Ems\EventSource;
use App\Enums\Ems\EventStatus;
use App\Enums\Ems\RiskLevel;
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
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 调度任务创建（POST /api/v1/dispatch/tasks，接口文档 06 §4.2.2）。
 *
 * 一次出警动作：指派车辆、建调度任务，并把急救事件一并落库。
 * 单事务内按序完成「建事件 → 建任务 → 写任务节点 → 事件推进 → 时间线/审计」，
 * 任一步失败整体回滚，不留下孤立事件。
 */
class DispatchTaskCreateService
{
    public function __construct(
        private readonly AmbulanceAvailabilityService $availability,
        private readonly DispatchTaskSynchronizer $synchronizer,
        private readonly EventTimelineWriter $timeline,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $source = $data['source'] ?? EventSource::MANUAL->value;

        // 自动建事件时校验事发时间不得晚于当前时间
        if (empty($data['eventId']) && ! empty($data['occurredAt'])) {
            $occurredAt = Carbon::createFromFormat('Y-m-d H:i:s', $data['occurredAt']);

            if ($occurredAt->gt(now())) {
                throw new BusinessException('事发时间不得晚于当前时间', ResponseCode::PARAM_ILLEGAL, null, 422);
            }
        }

        return DB::transaction(function () use ($data, $source): array {
            // extTaskNo 已存在时按派车处理：复用该任务，不新建
            $task = $this->findTaskByExtNo($data['extTaskNo'] ?? null);

            $ambulance = $this->availability->assertAssignable($data['ambulanceId']);

            $event = $this->resolveEvent($data, $task);
            $eventCreated = false;

            if ($event === null) {
                // 事件的 source 跟随任务：120 拉取的待派车任务建事件时仍记 EXT_120
                $event = $this->createEvent($data, $task?->source ?? $source);
                $eventCreated = true;
            }

            $this->assertEventDispatchable($event);
            $this->assertNoOtherActiveTask($event, $task);

            $task = $this->persistTask($task, $event, $ambulance, $source, $data);

            $event->status = EventStatus::DISPATCHED->value;
            $event->version = (int) $event->version + 1;
            $event->updated_by = RequestContext::userId();
            $event->save();

            $this->timeline->record(
                $event,
                EventAction::DISPATCH->value,
                EventStatus::ACCEPTED,
                EventStatus::DISPATCHED
            );

            // 联动任务状态、出车时间、任务节点与车辆状态
            $this->synchronizer->syncWithEvent($event, EventAction::DISPATCH);
            $task->refresh();

            Log::channel('business')->info('调度任务创建（出警）', [
                'task_id' => $task->id,
                'event_id' => $event->id,
                'ambulance_id' => $ambulance->id,
                'event_created' => $eventCreated,
            ]);

            return $this->payload($task, $event, $eventCreated, $ambulance);
        });
    }

    /**
     * 120 任务号已存在（已拉取到待派车队列）时复用任务；
     * 已派车或已完成则不允许再次派车。
     */
    private function findTaskByExtNo(?string $extTaskNo): ?EmsDispatchTask
    {
        if ($extTaskNo === null || $extTaskNo === '') {
            return null;
        }

        $task = EmsDispatchTask::query()
            ->where('ext_task_no', $extTaskNo)
            ->lockForUpdate()
            ->first();

        if ($task === null) {
            return null;
        }

        if ($task->status !== DispatchTaskStatus::PENDING->value) {
            throw new BusinessException(
                '该 120 任务号已派车或已完成，不能重复派车',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        return $task;
    }

    /**
     * 解析要挂接的事件：eventId > 任务已挂事件 > 同 120 任务号的存量事件。
     */
    private function resolveEvent(array $data, ?EmsDispatchTask $task): ?EmsEvent
    {
        if (! empty($data['eventId'])) {
            $event = EmsEvent::query()->lockForUpdate()->find($data['eventId']);

            if ($event === null) {
                throw new BusinessException('急救事件不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            return $event;
        }

        if ($task?->event_id !== null) {
            $event = EmsEvent::query()->lockForUpdate()->find($task->event_id);

            if ($event === null) {
                throw new BusinessException('任务关联的急救事件不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            return $event;
        }

        if (! empty($data['extTaskNo'])) {
            return EmsEvent::query()
                ->where('ext_task_no', $data['extTaskNo'])
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();
        }

        return null;
    }

    /**
     * 自动建事件：字段取自本请求，初始 ACCEPTED，随任务推进到 DISPATCHED。
     */
    private function createEvent(array $data, string $source): EmsEvent
    {
        $event = EmsEvent::query()->create([
            'event_no' => CodeGenerator::eventNo(),
            'status' => EventStatus::ACCEPTED->value,
            'risk_level' => $data['riskLevel'] ?? RiskLevel::MEDIUM->value,
            'chief_complaint' => $data['chiefComplaint'],
            'address' => $data['address'],
            'occurred_at' => $data['occurredAt'],
            'call_time' => null,
            'target_org_id' => $data['targetOrgId'] ?? null,
            'source' => $source,
            'ext_task_no' => $data['extTaskNo'],
            'sync_status' => SyncStatus::NONE->value,
            'version' => 0,
            'created_by' => RequestContext::userId(),
            'updated_by' => RequestContext::userId(),
        ]);

        $this->timeline->record($event, 'CREATE', null, EventStatus::ACCEPTED, '调度创建自动建档');

        return $event;
    }

    /**
     * 事件必须处于已接警（ACCEPTED）才允许出车；关闭或已推进的事件一律拒绝。
     */
    private function assertEventDispatchable(EmsEvent $event): void
    {
        if ($event->status === EventStatus::CLOSED->value) {
            throw new BusinessException(
                '事件已关闭，无法创建调度任务',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($event->status !== EventStatus::ACCEPTED->value) {
            throw new BusinessException(
                '当前事件状态不允许出警，请刷新后重试',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }
    }

    /**
     * 事件与任务一一对应：同一事件已有进行中任务时不允许再派。
     */
    private function assertNoOtherActiveTask(EmsEvent $event, ?EmsDispatchTask $reusedTask): void
    {
        $exists = EmsDispatchTask::query()
            ->where('event_id', $event->id)
            ->whereIn('status', DispatchTaskStatus::activeValues())
            ->when($reusedTask !== null, fn ($query) => $query->where('id', '!=', $reusedTask->id))
            ->exists();

        if ($exists) {
            throw new BusinessException(
                '该事件已有进行中的调度任务，不能重复派车',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }
    }

    /**
     * 复用任务只补车辆与关联信息：120 字段（地址、呼叫时间）已有值时不覆盖。
     */
    private function persistTask(
        ?EmsDispatchTask $task,
        EmsEvent $event,
        EmsAmbulance $ambulance,
        string $source,
        array $data
    ): EmsDispatchTask {
        $now = now();

        if ($task !== null) {
            $task->ambulance_id = $ambulance->id;
            $task->event_id = $event->id;
            $task->org_id ??= $event->target_org_id;
            $task->address ??= $event->address;
            $task->call_time ??= $event->call_time ?? $now;
            $task->accepted_at ??= $now;
            $task->dispatcher_id ??= RequestContext::userId();
            $task->updated_by = RequestContext::userId();
            $task->save();
        } else {
            $task = EmsDispatchTask::query()->create([
                'task_no' => CodeGenerator::taskNo(),
                'ext_task_no' => $data['extTaskNo'] ?? null,
                'source' => $source,
                'event_id' => $event->id,
                'patient_id' => $event->patient_id,
                'org_id' => $event->target_org_id,
                'ambulance_id' => $ambulance->id,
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
        }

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
    private function payload(EmsDispatchTask $task, EmsEvent $event, bool $eventCreated, EmsAmbulance $ambulance): array
    {
        return [
            'taskId' => (string) $task->id,
            'taskNo' => $task->task_no,
            'taskStatus' => $task->status,
            'extTaskNo' => $task->ext_task_no,
            'source' => $task->source,
            'ambulanceId' => $task->ambulance_id === null ? null : (string) $task->ambulance_id,
            'vehicleCode' => $ambulance->vehicle_code,
            'plateNo' => $ambulance->plate_no,
            'eventId' => (string) $event->id,
            'eventNo' => $event->event_no,
            'eventStatus' => $event->status,
            'eventCreated' => $eventCreated,
            'dispatchedAt' => $task->dispatched_at?->format('Y-m-d H:i:s'),
            'createdAt' => $task->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
