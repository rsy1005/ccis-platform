<?php

namespace App\Services\Consultation;

use App\Enums\MessageCategory;
use App\Enums\MessageLevel;
use App\Models\CstConsultation;
use App\Models\MsgMessage;
use App\Models\SysDutyQueue;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 协调通知对象解析与站内投递（接口文档 4.3.25）。
 *
 * 通知对象 = 该会诊所属值班队列的 admin_user_ids（库内注释：管理员/总值班），
 * 角色按科室归属推导：属于目标科室的记 DEPT_ADMIN，机构级的记 DUTY_MANAGER。
 *
 * 站内通知走 msg_message（category=CONSULTATION），按人投递；
 * SMS 本轮无短信通道，只在 channel 里留痕不真发。
 */
class CoordinationNotifier
{
    /**
     * 协调合并窗口：同一会诊 10 分钟内重复请求只留一条，不重复轰炸通知。
     */
    public const MERGE_MINUTES = 10;

    /**
     * 解析通知对象与角色。
     *
     * @return array{userIds: array<int, int>, roles: array<int, string>}
     */
    public function resolveTargets(?SysDutyQueue $queue, CstConsultation $consultation): array
    {
        if ($queue === null) {
            return ['userIds' => [], 'roles' => []];
        }

        $adminIds = array_values(array_unique(array_filter(array_map(
            'intval',
            $queue->admin_user_ids ?? []
        ))));

        if ($adminIds === []) {
            return ['userIds' => [], 'roles' => []];
        }

        $users = User::query()
            ->select(['id', 'dept_id', 'status', 'employment_status'])
            ->whereIn('id', $adminIds)
            ->get()
            ->keyBy(fn (User $user) => (int) $user->id);

        $userIds = [];
        $roles = [];

        foreach ($adminIds as $adminId) {
            $user = $users->get($adminId);

            if ($user === null || ! $this->isEffective($user)) {
                continue;
            }

            $userIds[] = $adminId;
            $roles[$adminId] = $this->roleOf($user, $consultation);
        }

        return ['userIds' => $userIds, 'roles' => $roles];
    }

    /**
     * 有效账号：启用且在职。
     */
    private function isEffective(User $user): bool
    {
        return $user->status === 'ENABLED' && $user->employment_status === 'ACTIVE';
    }

    /**
     * 角色推导：目标科室的记科室管理员，机构级的记总值班。
     */
    private function roleOf(User $user, CstConsultation $consultation): string
    {
        $deptId = $user->dept_id === null ? null : (int) $user->dept_id;
        $targetDeptId = $consultation->target_dept_id === null ? null : (int) $consultation->target_dept_id;

        return $deptId !== null && $deptId === $targetDeptId
            ? 'DEPT_ADMIN'
            : 'DUTY_MANAGER';
    }

    /**
     * 站内投递：按人写 msg_message。
     *
     * @param  array<int, int>  $userIds
     */
    public function deliverSite(CstConsultation $consultation, array $userIds, ?string $reason): int
    {
        if ($userIds === []) {
            return 0;
        }

        $description = $reason ?? ('会诊单 '.$consultation->consult_no.' 长时间无人接单，请求协调');

        foreach ($userIds as $userId) {
            MsgMessage::query()->create([
                'receiver_id' => $userId,
                'category' => MessageCategory::CONSULTATION,
                'level' => MessageLevel::III,
                'title' => '会诊请求协调',
                'description' => $description,
                'biz_type' => 'CONSULTATION',
                'biz_id' => $consultation->id,
                'target_path' => '/consultation/detail',
                'target_query' => ['id' => (string) $consultation->id],
                'read_at' => null,
                'created_at' => Carbon::now(),
            ]);
        }

        return count($userIds);
    }
}
