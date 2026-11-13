<?php

namespace App\Services\DutyQueue;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\ConsultationStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\SysDutyQueue;
use App\Models\SysDutyShift;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 值班队列维护的共用校验（接口文档 4.3.27）。
 *
 * 收敛三件事，避免建/改/启停各写一遍：
 *   1. org/dept + source 唯一（同范围内只允许一条启用中的队列）；
 *   2. 兜底医生与当班人员必须是存在且在岗的账号；
 *   3. 班次的时间区间递增。
 */
class DutyQueueGuard
{
    /**
     * 唯一性：同一 org + dept + source 只允许一条启用队列。
     *
     * @param  int|null  $ignoreId  修改时排除自身
     */
    public function assertScopeUnique(int $orgId, ?int $deptId, string $source, ?int $ignoreId = null): void
    {
        $exists = SysDutyQueue::query()
            ->enabled()
            ->where('org_id', $orgId)
            ->where('dept_id', $deptId)
            ->where('source', $source)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw new BusinessException(
                '同一机构+科室+来源范围已存在启用中的值班队列',
                ResponseCode::DUPLICATE_SUBMISSION,
                null,
                409
            );
        }
    }

    /**
     * 修改时的范围唯一性：只有启用中的队列占用唯一槽位，停用队列不校验。
     *
     * @param  array<string, mixed>  $payload
     */
    public function assertScopeFields(SysDutyQueue $queue, array $payload): void
    {
        if (! (bool) $queue->enabled) {
            return;
        }

        $this->assertScopeUnique(
            (int) $payload['org_id'],
            $payload['dept_id'],
            (string) $payload['source'],
            (int) $queue->id
        );
    }

    /**
     * 参与校验的人员：管理员 + 各班次当班人员（去重）。
     *
     * @param  array<int, mixed>  $adminUserIds
     * @param  array<int, array{user_ids: array<int, int>}>|null  $shifts
     * @return array<int, int>
     */
    public function collectStaffIds(array $adminUserIds, ?array $shifts): array
    {
        $ids = array_map('intval', $adminUserIds);

        foreach ($shifts ?? [] as $shift) {
            $ids = array_merge($ids, array_map('intval', $shift['user_ids'] ?? []));
        }

        return array_values(array_unique($ids));
    }

    /**
     * 兜底医生：必须存在且启用、在职。
     */
    public function assertFallbackDoctor(?int $doctorId): void
    {
        if ($doctorId === null) {
            return;
        }

        $user = User::query()->select(['id', 'status', 'employment_status'])->find($doctorId);

        if ($user === null) {
            throw new BusinessException('兜底值班医生不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $this->assertUserUsable($user, '兜底值班医生');
    }

    /**
     * 当班人员：全部必须存在且启用、在职。
     *
     * @param  array<int, int>  $userIds
     */
    public function assertStaffUsable(array $userIds): void
    {
        if ($userIds === []) {
            return;
        }

        $users = User::query()
            ->select(['id', 'status', 'employment_status'])
            ->whereIn('id', $userIds)
            ->get()
            ->keyBy(fn (User $user) => (int) $user->id);

        foreach ($userIds as $userId) {
            $user = $users->get((int) $userId);

            if ($user === null) {
                throw new BusinessException(
                    '当班人员不存在：'.$userId,
                    ResponseCode::DATA_NOT_FOUND,
                    null,
                    404
                );
            }

            $this->assertUserUsable($user, '当班人员');
        }
    }

    /**
     * 班次区间必须 end > start。
     *
     * @param  array<int, array{shift_type: string, start_at: string, end_at: string, user_ids: array<int, int>}>  $shifts
     */
    public function assertShiftRanges(array $shifts): void
    {
        foreach ($shifts as $index => $shift) {
            $start = Carbon::createFromFormat('Y-m-d H:i:s', $shift['start_at']);
            $end = Carbon::createFromFormat('Y-m-d H:i:s', $shift['end_at']);

            if ($end->lessThanOrEqualTo($start)) {
                throw new BusinessException(
                    '第 '.($index + 1).' 个班次的结束时间必须晚于开始时间',
                    ResponseCode::PARAM_ERROR,
                    null,
                    422
                );
            }
        }
    }

    /**
     * 停用前确认没有待接单的会诊引用该队列。
     */
    public function assertNoPendingConsultation(SysDutyQueue $queue): void
    {
        $exists = CstConsultation::query()
            ->where('queue_id', $queue->id)
            ->where('assignment_status', AssignmentStatus::PENDING->value)
            ->whereNotIn('status', [
                ConsultationStatus::FINISHED->value,
                ConsultationStatus::CANCELLED->value,
            ])
            ->exists();

        if ($exists) {
            throw new BusinessException(
                '该队列仍有待接单的会诊申请，不能停用',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }
    }

    /**
     * 整体替换班次：先删旧班次，再按快照批量写入。
     *
     * @param  array<int, array{shift_type: string, start_at: string, end_at: string, user_ids: array<int, int>}>  $shifts
     */
    public function replaceShifts(SysDutyQueue $queue, array $shifts): int
    {
        SysDutyShift::query()->where('queue_id', $queue->id)->delete();

        if ($shifts === []) {
            return 0;
        }

        $now = Carbon::now();

        SysDutyShift::query()->insert(array_map(fn (array $shift) => [
            'queue_id' => (int) $queue->id,
            'shift_type' => $shift['shift_type'],
            'start_at' => $shift['start_at'],
            'end_at' => $shift['end_at'],
            'user_ids' => json_encode(array_values($shift['user_ids']), JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ], $shifts));

        return count($shifts);
    }

    /**
     * 账号可用性：启用 + 在职。
     */
    private function assertUserUsable(User $user, string $label): void
    {
        if ($user->status !== 'ENABLED') {
            throw new BusinessException($label.'账号不可用', ResponseCode::PARAM_ERROR, null, 422);
        }

        if ($user->employment_status !== 'ACTIVE') {
            throw new BusinessException($label.'已离职或退休', ResponseCode::PARAM_ERROR, null, 422);
        }
    }
}
