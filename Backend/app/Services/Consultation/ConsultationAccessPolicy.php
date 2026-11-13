<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Enums\Sys\Occupation;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstParticipant;
use App\Models\User;

/**
 * 会诊访问控制（4.3.3 详情 / 4.3.9 入会链接 / 4.3.28 工作区共用）。
 *
 * 三个接口此前各自实现访问判定：工作区严格校验参与人、入会链接只校验「替他人签发」、
 * 详情完全不校验，导致同一条会诊「详情读得到、工作区进不去，绕过工作区直接签链接又能进会诊室」。
 * 本类把这些判定收敛到一处，接口之间不再各自发挥。
 *
 * 两类身份：
 *   - 参与人：会诊单归属人（申请人 / 负责人 / 目标医生 / 接诊医生）或 cst_participant 内本人行；
 *   - 管理员：sys_user.occupation = ADMIN。当前阶段 RBAC 暂缓（见 agent.md），
 *     没有权限码可判，只能按职业字段放行；管理员**只读**，不具备接单 / 开始 / 结束 / 转交资格。
 */
class ConsultationAccessPolicy
{
    /**
     * 会诊单上的归属人字段。接诊医生也要算：转交后 accepted_doctor_id 不同步 assignee_id。
     *
     * @return array<int, int>
     */
    public function ownerIds(CstConsultation $consultation): array
    {
        return array_map('intval', array_filter([
            $consultation->applicant_id,
            $consultation->assignee_id,
            $consultation->target_doctor_id,
            $consultation->accepted_doctor_id,
        ]));
    }

    /**
     * 会诊单归属人。
     */
    public function isOwner(CstConsultation $consultation, User $operator): bool
    {
        return in_array((int) $operator->id, $this->ownerIds($consultation), true);
    }

    /**
     * cst_participant 内是否有本人行（受邀专家、会诊室回写的在会人员）。
     */
    public function hasParticipantRow(CstConsultation $consultation, User $operator): bool
    {
        return CstParticipant::query()
            ->where('consultation_id', $consultation->id)
            ->where('user_id', (int) $operator->id)
            ->exists();
    }

    /**
     * 参与人 = 归属人或参与人表内本人行。
     */
    public function isParticipant(CstConsultation $consultation, User $operator): bool
    {
        return $this->isOwner($consultation, $operator)
            || $this->hasParticipantRow($consultation, $operator);
    }

    /**
     * 管理员：occupation = ADMIN 且账号启用。
     */
    public function isAdmin(User $operator): bool
    {
        return $operator->occupation === Occupation::ADMIN->value;
    }

    /**
     * 可否查看：参与人，或管理员（只读）。
     */
    public function canView(CstConsultation $consultation, User $operator): bool
    {
        return $this->isParticipant($consultation, $operator)
            || $this->isAdmin($operator);
    }

    /**
     * 可否执行会诊动作（接单 / 开始 / 结束 / 转交 / 写意见）：管理员旁路不含动作。
     */
    public function canOperate(CstConsultation $consultation, User $operator): bool
    {
        return $this->isParticipant($consultation, $operator);
    }

    /**
     * 无法查看时抛 403。
     *
     * @param  string  $message  场景化提示，各接口保持原有文案
     */
    public function assertCanView(CstConsultation $consultation, User $operator, string $message): void
    {
        if ($this->canView($consultation, $operator)) {
            return;
        }

        throw new BusinessException($message, ResponseCode::FORBIDDEN, null, 403);
    }
}
