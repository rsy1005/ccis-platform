<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationCoordination;
use App\Models\SysDutyQueue;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 请求协调（接口文档 4.3.25）。
 *
 * 无人接单超时后向目标机构管理员与总值班推送提醒，并记录一次协调请求。
 * **不改承接状态、不改会诊状态**，只产生提醒与留痕；
 * 协调结果由被协调人通过正常接单/转交体现。
 */
class ConsultationCoordinationService
{
    public function __construct(
        private readonly CoordinationNotifier $notifier,
        private readonly ConsultationTimelineWriter $timeline,
    ) {}

    /**
     * @param  array<int, string>  $channels
     * @return array{data: array<string, mixed>, msg: string}
     */
    public function request(
        int $consultationId,
        ?string $reason,
        array $channels,
        User $operator
    ): array {
        $consultation = CstConsultation::query()->find($consultationId);

        if ($consultation === null) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        // 同一会诊 10 分钟内重复请求做合并，返回最近一条，不重复轰炸通知
        $recent = $this->recentCoordination($consultationId);

        if ($recent !== null) {
            return [
                'data' => $this->payload(
                    $recent,
                    $this->rolesForUsers($recent->notified_user_ids ?? [], $consultation),
                    []
                ),
                'msg' => '已请求协调，10 分钟内不重复通知',
            ];
        }

        $queue = $this->queue($consultation);
        $targets = $this->notifier->resolveTargets($queue, $consultation);

        $delivered = 0;

        if (in_array('SITE', $channels, true)) {
            $delivered = $this->notifier->deliverSite($consultation, $targets['userIds'], $reason);
        }

        $record = DB::transaction(function () use ($consultation, $reason, $channels, $targets, $delivered, $operator): CstConsultationCoordination {
            return CstConsultationCoordination::query()->create([
                'consultation_id' => $consultation->id,
                'reason' => $reason,
                'channel' => implode(',', $channels),
                'notified_count' => $delivered,
                'notified_user_ids' => $targets['userIds'],
                'status' => $this->statusOf($targets['userIds'], $delivered),
                'created_by' => (int) $operator->id,
                'created_at' => Carbon::now(),
            ]);
        });

        // 只留痕，不改 assignment_status 与 status
        $this->timeline->record(
            $consultation,
            'NOTE',
            $consultation->status,
            $consultation->status,
            '请求协调'.($reason === null ? '' : '：'.$reason),
            $operator
        );

        $msg = $targets['userIds'] === []
            ? '未配置协调人'
            : '已发送协调提醒';

        return [
            'data' => $this->payload($record, $targets['roles'], $targets['userIds']),
            'msg' => $msg,
        ];
    }

    /**
     * 10 分钟内已有协调请求则复用。
     */
    private function recentCoordination(int $consultationId): ?CstConsultationCoordination
    {
        return CstConsultationCoordination::query()
            ->where('consultation_id', $consultationId)
            ->where('created_at', '>=', Carbon::now()->subMinutes(CoordinationNotifier::MERGE_MINUTES))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * 送达状态：全有效=已发送，部分有效=部分送达，无有效人=失败。
     *
     * @param  array<int, int>  $userIds
     */
    private function statusOf(array $userIds, int $delivered): string
    {
        if ($userIds === []) {
            return 'FAILED';
        }

        return $delivered === count($userIds) ? 'SENT' : 'PARTIAL';
    }

    private function queue(CstConsultation $consultation): ?SysDutyQueue
    {
        if ($consultation->queue_id === null) {
            return null;
        }

        return SysDutyQueue::query()->find($consultation->queue_id);
    }

    /**
     * @param  array<int, string>  $roles
     * @param  array<int, int>  $userIds
     * @return array<string, mixed>
     */
    private function payload(CstConsultationCoordination $record, array $roles, array $userIds): array
    {
        $notifiedUserIds = $record->notified_user_ids ?? [];

        return [
            'id' => (string) $record->id,
            'consultationId' => (string) $record->consultation_id,
            'status' => $record->status,
            'notifiedCount' => (int) $record->notified_count,
            'notifiedRoles' => $this->rolesOf($notifiedUserIds, $roles),
            'createdAt' => optional($record->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 合并分支重算被通知人角色：表内只落了 notified_user_ids，未落角色。
     * 口径与 CoordinationNotifier 一致：目标科室人员记 DEPT_ADMIN，其余记 DUTY_MANAGER。
     *
     * @param  array<int, int|string>  $userIds
     * @return array<int, string> 用户 ID => 角色
     */
    private function rolesForUsers(array $userIds, CstConsultation $consultation): array
    {
        if ($userIds === []) {
            return [];
        }

        $users = User::query()
            ->select(['id', 'dept_id'])
            ->whereIn('id', array_map('intval', $userIds))
            ->get();

        $targetDeptId = $consultation->target_dept_id === null ? null : (int) $consultation->target_dept_id;
        $roles = [];

        foreach ($users as $user) {
            $deptId = $user->dept_id === null ? null : (int) $user->dept_id;

            $roles[(int) $user->id] = $deptId !== null && $deptId === $targetDeptId
                ? 'DEPT_ADMIN'
                : 'DUTY_MANAGER';
        }

        return $roles;
    }

    /**
     * 被通知角色列表（去重后按角色名排序）。
     *
     * @param  array<int, int>  $notifiedUserIds
     * @param  array<int, string>  $roles
     * @return array<int, string>
     */
    private function rolesOf(array $notifiedUserIds, array $roles): array
    {
        $result = [];

        foreach ($notifiedUserIds as $userId) {
            $role = $roles[(int) $userId] ?? 'DUTY_MANAGER';

            if (! in_array($role, $result, true)) {
                $result[] = $role;
            }
        }

        sort($result);

        return $result;
    }
}
