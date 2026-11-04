<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;
use App\Models\SysDutyQueue;
use App\Models\SysDutyShift;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 转交目标解析与接收人资格校验（接口文档 4.3.21 / 4.3.22 / 4.3.23）。
 *
 * 目标二选一：转给指定医生（targetDoctorId）或转给值班队列（targetQueueId）。
 * 接收人资格：同机构在职医生，或目标队列当班人员。
 */
class HandoverTargetResolver
{
    /**
     * 解析并校验转交目标。
     *
     * @return array{doctorId: ?int, queueId: ?int}
     */
    public function resolve(CstConsultation $consultation, ?int $doctorId, ?int $queueId): array
    {
        if ($doctorId === null && $queueId === null) {
            throw new BusinessException(
                '转交目标必填：指定医生或值班队列二选一',
                ResponseCode::PARAM_MISSING,
                null,
                422
            );
        }

        if ($doctorId !== null && $queueId !== null) {
            throw new BusinessException(
                '转交目标只能二选一：指定医生或值班队列',
                ResponseCode::PARAM_ERROR,
                null,
                422
            );
        }

        if ($queueId !== null) {
            $queue = SysDutyQueue::query()->find($queueId);

            if ($queue === null) {
                throw new BusinessException('值班队列不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            if (! $queue->enabled) {
                throw new BusinessException(
                    '值班队列已停用',
                    ResponseCode::DUTY_QUEUE_NOT_CONFIGURED,
                    null,
                    422
                );
            }

            return ['doctorId' => null, 'queueId' => (int) $queue->id];
        }

        return ['doctorId' => $doctorId, 'queueId' => null];
    }

    /**
     * 校验指定接收人是否有资格承接。
     *
     * 资格：与接收机构相同且账号启用，或在目标队列当班名单内。
     */
    public function assertDoctorEligible(CstConsultation $consultation, int $doctorId): User
    {
        $doctor = User::query()
            ->select(['id', 'name', 'org_id', 'dept_id', 'status'])
            ->find($doctorId);

        if ($doctor === null) {
            throw new BusinessException('接收医生不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if ($doctor->status !== 'ENABLED') {
            throw new BusinessException(
                '接收医生账号不可用',
                ResponseCode::FORBIDDEN,
                null,
                403
            );
        }

        $sameOrg = $doctor->org_id !== null
            && (int) $doctor->org_id === (int) $consultation->target_org_id;

        if ($sameOrg || $this->isOnDuty($consultation->queue_id, $doctor)) {
            return $doctor;
        }

        throw new BusinessException(
            '接收医生既不是接收机构在职医生，也不在目标队列当班名单内',
            ResponseCode::FORBIDDEN,
            null,
            403
        );
    }

    /**
     * 接收方是否有权处理这条转交。
     *
     * 被转交人本人，或接收队列当班人员。
     */
    public function assertCanHandle(CstConsultation $consultation, CstConsultationHandover $handover, User $operator): void
    {
        if ($handover->to_doctor_id !== null && (int) $handover->to_doctor_id === (int) $operator->id) {
            return;
        }

        $queueId = $handover->to_queue_id ?? $consultation->queue_id;

        if ($this->isOnDuty($queueId, $operator)) {
            return;
        }

        throw new BusinessException(
            '只有被转交人本人或目标队列当班人员可以处理该转交',
            ResponseCode::FORBIDDEN,
            null,
            403
        );
    }

    /**
     * 是否在指定队列的当班名单内。
     */
    private function isOnDuty(?int $queueId, User $user): bool
    {
        if ($queueId === null) {
            return false;
        }

        $shifts = SysDutyShift::query()
            ->where('queue_id', $queueId)
            ->onDutyAt(Carbon::now())
            ->get();

        foreach ($shifts as $shift) {
            $userIds = array_map('intval', $shift->user_ids ?? []);

            if (in_array((int) $user->id, $userIds, true)) {
                return true;
            }
        }

        return false;
    }
}
