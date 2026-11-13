<?php

namespace App\Services\DutyQueue;

use App\Models\SysDutyQueue;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 新增值班队列（接口文档 4.3.27）。
 *
 * 校验顺序：范围唯一 → 兜底医生 → 人员可用性 → 班次区间，
 * 全部通过后在同一事务内写队列与班次快照，避免留半条配置。
 */
class DutyQueueCreateService
{
    public function __construct(
        private readonly DutyQueueGuard $guard,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(array $payload, User $operator): array
    {
        $this->guard->assertScopeUnique(
            (int) $payload['org_id'],
            $payload['dept_id'],
            (string) $payload['source']
        );
        $this->guard->assertFallbackDoctor($payload['fallback_doctor_id']);

        $shifts = $payload['shifts'] ?? [];

        $this->guard->assertStaffUsable(
            $this->guard->collectStaffIds($payload['admin_user_ids'] ?? [], $shifts)
        );
        $this->guard->assertShiftRanges($shifts);

        $result = DB::transaction(function () use ($payload, $shifts): array {
            $queue = SysDutyQueue::query()->create([
                'name' => $payload['name'],
                'org_id' => (int) $payload['org_id'],
                'dept_id' => $payload['dept_id'],
                'source' => (string) $payload['source'],
                'confirm_limit_minutes' => (int) $payload['confirm_limit_minutes'],
                'fallback_doctor_id' => $payload['fallback_doctor_id'],
                'admin_user_ids' => $payload['admin_user_ids'],
                'enabled' => true,
            ]);

            return [
                'queue' => $queue,
                'shiftCount' => $this->guard->replaceShifts($queue, $shifts),
            ];
        });

        /** @var SysDutyQueue $queue */
        $queue = $result['queue'];

        Log::channel('business')->info('值班队列已创建', [
            'queue_id' => $queue->id,
            'org_id' => $queue->org_id,
            'dept_id' => $queue->dept_id,
            'source' => $queue->source,
            'operator_id' => $operator->id,
        ]);

        return $this->payload($queue, (int) $result['shiftCount']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SysDutyQueue $queue, int $shiftCount): array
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
