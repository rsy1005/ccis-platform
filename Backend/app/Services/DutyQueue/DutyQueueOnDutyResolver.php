<?php

namespace App\Services\DutyQueue;

use App\Models\SysDutyQueue;
use App\Models\SysDutyShift;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 指定时刻的当班人员解析（接口文档 4.3.26）。
 *
 * 与 DutyQueueResolver 的差别：后者固定按「此刻」解析，
 * 而值班队列查询要支持传入 at（解析时刻），用于回看历史某刻谁当班。
 *
 * 跨零点班次按开始日期归属：start_at <= at <= end_at 即在班，
 * 跨零点时 end_at 已落到次日，故 at 在次日 0 点后仍算前一晚的班。
 */
class DutyQueueOnDutyResolver
{
    /**
     * 批量解析各队列在指定时刻的当班人员。
     *
     * @param  iterable<SysDutyQueue>  $queues
     * @return array<int, array<int, array{userId: int, name: ?string, phone: ?string, shiftType: string}>> 队列 ID => 当班人列表
     */
    public function resolve(iterable $queues, Carbon $at): array
    {
        $queueIds = [];

        foreach ($queues as $queue) {
            if ($queue !== null) {
                $queueIds[] = (int) $queue->id;
            }
        }

        if ($queueIds === []) {
            return [];
        }

        $shifts = SysDutyShift::query()
            ->whereIn('queue_id', $queueIds)
            ->onDutyAt($at)
            ->orderBy('start_at')
            ->get();

        if ($shifts->isEmpty()) {
            return [];
        }

        $userIds = [];

        foreach ($shifts as $shift) {
            foreach ($shift->user_ids ?? [] as $userId) {
                $userIds[] = (int) $userId;
            }
        }

        $users = User::query()
            ->select(['id', 'name', 'phone'])
            ->whereIn('id', array_values(array_unique($userIds)))
            ->get()
            ->keyBy(fn (User $user) => (int) $user->id);

        $result = [];

        foreach ($shifts as $shift) {
            $queueId = (int) $shift->queue_id;
            $result[$queueId] ??= [];

            foreach ($shift->user_ids ?? [] as $userId) {
                $userId = (int) $userId;

                // 重叠班次里同一人只出现一次，保留最早命中班次的 shiftType
                if (isset($result[$queueId][$userId])) {
                    continue;
                }

                $user = $users->get($userId);

                $result[$queueId][$userId] = [
                    'userId' => $userId,
                    'name' => $user?->name,
                    'phone' => $user?->phone,
                    'shiftType' => $shift->shift_type,
                ];
            }
        }

        return array_map(fn (array $people) => array_values($people), $result);
    }
}
