<?php

namespace App\Services\DutyQueue;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysDutyQueue;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * 启用 / 停用值班队列（接口文档 4.3.27，PUT /duty-queues/{id}/status）。
 *
 * 启用前重新校验范围唯一；停用前确认没有待接单的会诊引用，
 * 避免把仍在等待承接的申请断掉路由。重复设置同一状态按幂等处理。
 */
class DutyQueueStatusService
{
    public function __construct(
        private readonly DutyQueueGuard $guard,
    ) {}

    /**
     * @return array{data: array<string, mixed>, msg: string}
     */
    public function update(int $id, bool $enabled, User $operator): array
    {
        $queue = SysDutyQueue::query()->find($id);

        if ($queue === null) {
            throw new BusinessException('值班队列不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if ((bool) $queue->enabled === $enabled) {
            return [
                'data' => $this->payload($queue),
                'msg' => $enabled ? '队列已处于启用状态' : '队列已处于停用状态',
            ];
        }

        if ($enabled) {
            $this->guard->assertScopeUnique(
                (int) $queue->org_id,
                $queue->dept_id === null ? null : (int) $queue->dept_id,
                (string) $queue->source,
                (int) $queue->id
            );
        } else {
            $this->guard->assertNoPendingConsultation($queue);
        }

        $queue->forceFill(['enabled' => $enabled])->save();

        Log::channel('business')->info('值班队列启停已变更', [
            'queue_id' => $queue->id,
            'enabled' => $enabled,
            'operator_id' => $operator->id,
        ]);

        return [
            'data' => $this->payload($queue),
            'msg' => $enabled ? '队列已启用' : '队列已停用',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SysDutyQueue $queue): array
    {
        return [
            'id' => (string) $queue->id,
            'enabled' => (bool) $queue->enabled,
            'updatedAt' => optional($queue->updated_at)->format('Y-m-d H:i:s'),
        ];
    }
}
