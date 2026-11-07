<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\SysDutyQueue;
use App\Models\SysDutyShift;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 会诊分派解析与资格校验（接口文档 4.3.5）。
 *
 * 分派（传 `doctorId`）的三道闸：
 *   1. 会诊必须已绑定值班队列，否则 403；
 *   2. 操作人必须是该队列的管理员（`sys_duty_queue.admin_user_ids`），否则 403；
 *   3. 被分派医生必须在该队列**当前时刻的当班班次**内，否则 403。
 */
class ConsultationDispatchResolver
{
    /**
     * 解析分派目标医生；任一校验不通过直接抛业务异常。
     */
    public function resolve(CstConsultation $consultation, int $doctorId, User $operator): User
    {
        $queue = $this->queue($consultation);

        if ($queue === null) {
            throw new BusinessException(
                '该会诊未配置值班队列，无法分派',
                ResponseCode::FORBIDDEN,
                null,
                403
            );
        }

        if (! $this->isQueueAdmin($queue, $operator)) {
            throw new BusinessException(
                '只有队列管理员可以分派会诊',
                ResponseCode::FORBIDDEN,
                null,
                403
            );
        }

        $doctor = User::query()
            ->select(['id', 'name', 'org_id', 'dept_id'])
            ->find($doctorId);

        if ($doctor === null) {
            throw new BusinessException('指定医生不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if (! $this->isOnDuty($queue, $doctor)) {
            throw new BusinessException(
                '被分派医生不在该队列当班名单内',
                ResponseCode::FORBIDDEN,
                null,
                403
            );
        }

        return $doctor;
    }

    /**
     * 队列管理员：sys_duty_queue.admin_user_ids 含操作人。
     */
    private function isQueueAdmin(SysDutyQueue $queue, User $operator): bool
    {
        $adminIds = $queue->admin_user_ids ?? [];

        return in_array((int) $operator->id, array_map('intval', $adminIds), true);
    }

    /**
     * 当班判定：该医生出现在队列当前时刻的班次名单里。
     */
    private function isOnDuty(SysDutyQueue $queue, User $doctor): bool
    {
        $shifts = SysDutyShift::query()
            ->where('queue_id', $queue->id)
            ->onDutyAt(Carbon::now())
            ->get();

        foreach ($shifts as $shift) {
            $userIds = array_map('intval', $shift->user_ids ?? []);

            if (in_array((int) $doctor->id, $userIds, true)) {
                return true;
            }
        }

        return false;
    }

    private function queue(CstConsultation $consultation): ?SysDutyQueue
    {
        if ($consultation->queue_id === null) {
            return null;
        }

        return SysDutyQueue::query()->find($consultation->queue_id);
    }
}
