<?php

namespace App\Services\EmergencyDispatch\DispatchTask;

use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\Ems\SyncStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsDispatchTask;
use App\Models\SysUser;

/**
 * 调度任务详情（GET /api/v1/dispatch/tasks/{id}）。
 *
 * 返回全部节点时间、执行人员与车辆信息；不内嵌事件病历与患者临床详情。
 */
class DispatchTaskDetailService
{
    /**
     * @return array<string, mixed>
     */
    public function detail(int|string $id): array
    {
        $task = EmsDispatchTask::query()
            ->with(['nodes', 'crew', 'ambulance', 'event:id,event_no'])
            ->find($id);

        if ($task === null) {
            throw new BusinessException('调度任务不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $ambulance = $task->ambulance;

        return [
            'id' => (string) $task->id,
            'taskNo' => $task->task_no,
            'extTaskNo' => $task->ext_task_no,
            'source' => $task->source,
            'status' => $task->status,
            'currentStatusName' => (DispatchTaskStatus::tryFrom((string) $task->status)
                ?? DispatchTaskStatus::PENDING)->label(),
            'eventId' => $task->event_id === null ? null : (string) $task->event_id,
            'eventNo' => $task->event?->event_no,
            'ambulanceId' => $task->ambulance_id === null ? null : (string) $task->ambulance_id,
            'vehicleCode' => $ambulance?->vehicle_code,
            'plateNo' => $ambulance?->plate_no,
            'callTime' => $task->call_time?->format('Y-m-d H:i:s'),
            'address' => $task->address,
            'dispatcherName' => $this->dispatcherName($task),
            'syncedAt' => $task->synced_at?->format('Y-m-d H:i:s'),
            'syncStatus' => (SyncStatus::tryFrom((string) $task->sync_status) ?? SyncStatus::NONE)->apiLabel(),
            'nodes' => $task->nodes->map(fn ($node): array => [
                'node' => $node->node,
                'occurredAt' => $node->occurred_at?->format('Y-m-d H:i:s'),
                'operatorName' => $node->operator_name,
            ])->all(),
            'crew' => $task->crew->map(fn ($member): array => [
                'name' => $member->name,
                'role' => $member->role,
            ])->all(),
        ];
    }

    private function dispatcherName(EmsDispatchTask $task): ?string
    {
        if ($task->dispatcher_id === null) {
            return null;
        }

        return SysUser::query()->whereKey($task->dispatcher_id)->value('name');
    }
}
