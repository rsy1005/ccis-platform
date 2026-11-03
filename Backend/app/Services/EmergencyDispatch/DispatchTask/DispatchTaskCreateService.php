<?php

namespace App\Services\EmergencyDispatch\DispatchTask;

use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\Ems\EventStatus;
use App\Enums\Ems\SyncStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsDispatchNode;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;
use App\Services\EmergencyDispatch\Support\AmbulanceAvailabilityService;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 调度任务创建（POST /api/v1/dispatch/tasks）。
 *
 * 手工兜底入口：source 固定 MANUAL；为事件建任务并指派车辆，
 * 校验车辆在线/空闲与任务冲突，写任务节点与审计。
 */
class DispatchTaskCreateService
{
    public function __construct(private readonly AmbulanceAvailabilityService $availability) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        if (($data['source'] ?? 'MANUAL') !== 'MANUAL') {
            throw new BusinessException('120 来源任务不支持手工创建', ResponseCode::PARAM_ILLEGAL);
        }

        return DB::transaction(function () use ($data): array {
            $event = EmsEvent::query()->lockForUpdate()->find($data['eventId']);

            if ($event === null) {
                throw new BusinessException('关联急救事件不存在', ResponseCode::DATA_NOT_FOUND);
            }

            if ($event->status === EventStatus::CLOSED->value) {
                throw new BusinessException('事件已关闭，无法创建调度任务', ResponseCode::BUSINESS_STATE_FORBIDDEN);
            }

            $ambulance = $this->availability->assertAssignable($data['ambulanceId']);
            $now = now();

            $task = EmsDispatchTask::query()->create([
                'task_no' => CodeGenerator::taskNo(),
                'source' => 'MANUAL',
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

            EmsDispatchNode::firstOrCreate(
                ['task_id' => $task->id, 'node' => 'ACCEPT'],
                [
                    'occurred_at' => $now,
                    'operator_id' => RequestContext::userId(),
                    'operator_name' => RequestContext::username(),
                ]
            );

            Log::channel('business')->info('手工创建调度任务', [
                'task_id' => $task->id,
                'event_id' => $event->id,
                'ambulance_id' => $ambulance->id,
            ]);

            return [
                'id' => (string) $task->id,
                'taskNo' => $task->task_no,
                'source' => $task->source,
                'eventId' => (string) $task->event_id,
                'ambulanceId' => (string) $task->ambulance_id,
                'status' => $task->status,
                'syncStatus' => (SyncStatus::tryFrom((string) $task->sync_status) ?? SyncStatus::NONE)->apiLabel(),
                'createdAt' => $task->created_at?->format('Y-m-d H:i:s'),
            ];
        });
    }
}
