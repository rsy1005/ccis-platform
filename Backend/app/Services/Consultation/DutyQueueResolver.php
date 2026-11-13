<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\ConsultationSource;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysDutyQueue;
use App\Models\SysDutyShift;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 值班队列解析（sys_duty_queue，差异清单 11）。
 *
 * 回退链（用户确认）：从精确到粗，命中即停：
 *   (org, dept, source) -> (org, dept, ALL)
 *   -> (org, 空, source) -> (org, 空, ALL)
 * 四步落空返回 null，由调用方抛 422 40020，不得静默落成无人接单。
 */
class DutyQueueResolver
{
    public function resolve(?int $orgId, ?int $deptId, ConsultationSource $source): ?SysDutyQueue
    {
        if ($orgId === null) {
            return null;
        }

        $candidates = [];

        if ($deptId !== null) {
            $candidates[] = [$deptId, $source->value];
            $candidates[] = [$deptId, 'ALL'];
        }

        $candidates[] = [null, $source->value];
        $candidates[] = [null, 'ALL'];

        foreach ($candidates as [$candidateDeptId, $candidateSource]) {
            $queue = SysDutyQueue::query()
                ->enabled()
                ->where('org_id', $orgId)
                ->where('dept_id', $candidateDeptId)
                ->where('source', $candidateSource)
                ->orderByDesc('updated_at')
                ->first();

            if ($queue !== null) {
                return $queue;
            }
        }

        return null;
    }

    /**
     * 队列兜底值班医生：fallback_doctor_id 优先，未配置取该时刻当班人员第一人。
     *
     * @return array{doctorId: ?int, fromShift: bool}
     */
    public function resolveFallbackDoctorId(SysDutyQueue $queue): array
    {
        if ($queue->fallback_doctor_id !== null) {
            return ['doctorId' => (int) $queue->fallback_doctor_id, 'fromShift' => false];
        }

        $shift = SysDutyShift::query()
            ->where('queue_id', $queue->id)
            ->onDutyAt(Carbon::now())
            ->orderByDesc('start_at')
            ->first();

        $firstUserId = $shift?->user_ids[0] ?? null;

        return ['doctorId' => $firstUserId === null ? null : (int) $firstUserId, 'fromShift' => true];
    }

    /**
     * 队列可用性：兜底值班医生一个都没有 → 队列不可用。
     *
     * 接口文档 4.3.26：fallback_doctor_id 优先、为空取该时刻当班人员第一人，
     * 两者都没有则队列视为不可用，会诊发起/改目标报 422 40020，
     * 不得静默落成无人接单。
     */
    public function assertUsable(SysDutyQueue $queue): void
    {
        if ($this->resolveFallbackDoctorId($queue)['doctorId'] === null) {
            throw new BusinessException(
                '该科室值班队列当前无可接单人员，请稍后重试或指定接诊医生',
                ResponseCode::DUTY_QUEUE_NOT_CONFIGURED,
                null,
                422
            );
        }
    }

    /**
     * 批量取兜底医生（列表页防 N+1）：先取配置的，再对未配置的队列查当班班次。
     *
     * @param  iterable<SysDutyQueue>  $queues
     * @return array<int, User> 队列 ID => 兜底医生
     */
    public function fallbackDoctorsForQueues(iterable $queues): array
    {
        $configuredIds = [];
        $pendingQueueIds = [];

        foreach ($queues as $queue) {
            if ($queue === null) {
                continue;
            }

            if ($queue->fallback_doctor_id !== null) {
                $configuredIds[(int) $queue->id] = (int) $queue->fallback_doctor_id;

                continue;
            }

            $pendingQueueIds[] = (int) $queue->id;
        }

        if ($pendingQueueIds !== []) {
            $shifts = SysDutyShift::query()
                ->whereIn('queue_id', $pendingQueueIds)
                ->onDutyAt(Carbon::now())
                ->orderByDesc('start_at')
                ->get();

            /** @var SysDutyShift $shift */
            foreach ($shifts as $shift) {
                $queueId = (int) $shift->queue_id;

                if (! isset($configuredIds[$queueId]) && isset($shift->user_ids[0])) {
                    $configuredIds[$queueId] = (int) $shift->user_ids[0];
                }
            }
        }

        if ($configuredIds === []) {
            return [];
        }

        $users = User::query()
            ->whereIn('id', array_values(array_unique($configuredIds)))
            ->get()
            ->keyBy(fn (User $user) => (int) $user->id);

        $result = [];

        foreach ($configuredIds as $queueId => $doctorId) {
            if (isset($users[$doctorId])) {
                $result[$queueId] = $users[$doctorId];
            }
        }

        return $result;
    }
}
