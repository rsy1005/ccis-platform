<?php

namespace App\Services\DutyQueue;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysDutyQueue;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 修改值班队列（接口文档 4.3.27，PUT /duty-queues/{id}）。
 *
 * 整体更新基础字段；shifts 为 null 表示本次不动班次，
 * 传数组则按快照整体替换（旧班次全部删除后重建）。
 */
class DutyQueueUpdateService
{
    public function __construct(
        private readonly DutyQueueGuard $guard,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function update(int $id, array $payload, User $operator): array
    {
        $queue = SysDutyQueue::query()->find($id);

        if ($queue === null) {
            throw new BusinessException('值班队列不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $this->guard->assertScopeFields($queue, $payload);
        $this->guard->assertFallbackDoctor($payload['fallback_doctor_id']);

        $shifts = $payload['shifts'] ?? null;

        $this->guard->assertStaffUsable(
            $this->guard->collectStaffIds($payload['admin_user_ids'] ?? [], $shifts)
        );

        if ($shifts !== null) {
            $this->guard->assertShiftRanges($shifts);
        }

        $shiftCount = DB::transaction(function () use ($queue, $payload, $shifts): int {
            $queue->fill([
                'name' => $payload['name'],
                'org_id' => (int) $payload['org_id'],
                'dept_id' => $payload['dept_id'],
                'source' => (string) $payload['source'],
                'confirm_limit_minutes' => (int) $payload['confirm_limit_minutes'],
                'fallback_doctor_id' => $payload['fallback_doctor_id'],
                'admin_user_ids' => $payload['admin_user_ids'],
            ])->save();

            if ($shifts === null) {
                return (int) $queue->shifts()->count();
            }

            return $this->guard->replaceShifts($queue, $shifts);
        });

        Log::channel('business')->info('值班队列已修改', [
            'queue_id' => $queue->id,
            'shift_count' => $shiftCount,
            'operator_id' => $operator->id,
        ]);

        return $this->present($queue, $shiftCount);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(SysDutyQueue $queue, int $shiftCount): array
    {
        return [
            'id' => (string) $queue->id,
            'name' => $queue->name,
            'confirmLimitMinutes' => (int) $queue->confirm_limit_minutes,
            'shiftCount' => $shiftCount,
            'enabled' => (bool) $queue->enabled,
            'createdAt' => optional($queue->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}
