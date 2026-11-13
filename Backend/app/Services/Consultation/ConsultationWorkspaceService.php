<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\ConsultationStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;
use App\Models\CstOpinion;
use App\Models\CstParticipant;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * 会诊统一工作区（接口文档 4.3.28）。
 *
 * 一次返回进入会诊所需全部数据：详情摘要、承接块、参与人（前 20）、
 * 最近 20 条意见（倒序）、素材（本期固定空）、房间三态、本人入会链接与可用动作。
 *
 * 权限口径（判定统一走 ConsultationAccessPolicy，与 4.3.3 详情、4.3.9 入会链接同一套）：
 *   - 参与人 = 会诊单归属人 + cst_participant 内的本人行，可进入并按状态拿可用动作；
 *   - 管理员（occupation=ADMIN）可进入**查看**，permissions 全 false，入会链接按 GUEST 身份签发；
 *   - 两者之外 403；
 *   - 已结束 / 已取消允许查看，permissions 全 false，msg 说明原因；
 *   - joinUrl 复用 4.3.9 现签逻辑，签发失败降级为 null，不阻断整页渲染；
 *     已结束 / 已取消不再现签，避免为已关闭的会诊重建房间。
 */
class ConsultationWorkspaceService
{
    private const COLUMNS = [
        'id', 'consult_no', 'title', 'status', 'source', 'patient_id', 'event_id',
        'applicant_id', 'applicant_org_id', 'applicant_dept_id',
        'target_org_id', 'target_dept_id', 'target_doctor_id',
        // 接诊医生：参与人判定要用它，不能漏选（否则恒为 null，判定分支失效）
        'accepted_doctor_id',
        'queue_id', 'assignment_status', 'assignee_id', 'assigned_at',
        'sla_deadline', 'sla_status',
        'media_mode', 'rtc_sync_status', 'rtc_status', 'room_status',
        'rtc_session_id', 'room_id', 'rtc_url',
        'remark', 'conclusion', 'started_at', 'finished_at', 'deleted_at',
        'version', 'created_at', 'updated_at',
    ];

    /**
     * 工作区内参与人与意见的返回上限。
     */
    private const LIMIT = 20;

    public function __construct(
        private readonly ConsultationDetailPresenter $detailPresenter,
        private readonly ConsultationParticipantPresenter $participantPresenter,
        private readonly ConsultationOpinionPresenter $opinionPresenter,
        private readonly ConsultationJoinLinkService $joinLinkService,
        private readonly ConsultationAccessPolicy $accessPolicy,
    ) {}

    /**
     * @return array{data: array<string, mixed>, msg: string}
     */
    public function workspace(int $id, User $operator): array
    {
        // 已取消会诊是软删，工作区仍允许进入查看（文档 4.3.28）
        $consultation = CstConsultation::withTrashed()
            ->where('biz_category', 'CONSULT')
            ->select(self::COLUMNS)
            ->with([
                // 患者被软删（如合并档案）时仍要回显历史患者信息
                'patient' => fn ($query) => $query->withTrashed()->select([
                    'id', 'patient_no', 'name', 'gender', 'age', 'stage', 'patient_type', 'identity_status',
                ]),
                'dutyQueue',
                'targetDoctor:id,name',
                'assignee:id,name',
            ])
            ->find($id);

        if ($consultation === null) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $this->assertViewable($consultation, $operator);

        $detail = $this->detailPresenter->present($consultation, $this->pendingHandover($id));
        $permissions = $this->permissions($consultation, $operator);

        return [
            'data' => [
                'consultation' => $detail,
                'assignment' => $detail['assignment'],
                'participants' => $this->participants($id),
                'recentOpinions' => $this->recentOpinions($id),
                'materials' => [],
                'room' => [
                    'mediaMode' => $consultation->media_mode,
                    'rtcStatus' => $consultation->rtc_status,
                    'roomStatus' => $consultation->room_status,
                ],
                'joinUrl' => $this->joinUrl($consultation, $operator),
                'permissions' => $permissions,
            ],
            'msg' => $this->message($consultation),
        ];
    }

    /**
     * 访问判定：参与人或管理员可进入，其余 403。
     *
     * 管理员不是参与人时只读（permissions 由 permissions() 判定），但仍会拿到一条
     * 以 GUEST 身份签发的本人入会链接，供巡查时旁听。
     */
    private function assertViewable(CstConsultation $consultation, User $operator): void
    {
        $this->accessPolicy->assertCanView(
            $consultation,
            $operator,
            '您不是该会诊的参与人，无权进入工作区'
        );
    }

    /**
     * 可用动作：与 4.3.5 / 4.3.6 / 4.3.7 / 4.3.21 的实际校验口径保持一致。
     *
     * 管理员旁路只放行查看，不产生任何动作权限：非参与人一律四项 false，
     * 否则页面会出现「管理员点开始会诊 → 后端 403」的死按钮。
     *
     * @return array{canAccept: bool, canHandover: bool, canStart: bool, canFinish: bool}
     */
    private function permissions(CstConsultation $consultation, User $operator): array
    {
        if (! $this->accessPolicy->canOperate($consultation, $operator)) {
            return [
                'canAccept' => false,
                'canHandover' => false,
                'canStart' => false,
                'canFinish' => false,
            ];
        }

        $active = ! in_array($consultation->status, [
            ConsultationStatus::FINISHED->value,
            ConsultationStatus::CANCELLED->value,
        ], true);

        $isAssignee = $consultation->assignee_id !== null
            && (int) $consultation->assignee_id === (int) $operator->id;

        return [
            'canAccept' => $active && $consultation->assignment_status === AssignmentStatus::PENDING->value,
            'canHandover' => $active
                && $consultation->assignment_status === AssignmentStatus::ACCEPTED->value
                && ($isAssignee || $this->isQueueAdmin($consultation, $operator)),
            'canStart' => $active && $consultation->status === ConsultationStatus::ACCEPTED->value,
            'canFinish' => $active && $consultation->status === ConsultationStatus::IN_PROGRESS->value,
        ];
    }

    private function isQueueAdmin(CstConsultation $consultation, User $operator): bool
    {
        $queue = $consultation->dutyQueue;

        if ($queue === null) {
            return false;
        }

        return in_array((int) $operator->id, array_map('intval', $queue->admin_user_ids ?? []), true);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function participants(int $consultationId): array
    {
        return CstParticipant::query()
            ->where('consultation_id', $consultationId)
            ->orderBy('role')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (CstParticipant $row) => $this->participantPresenter->present($row))
            ->all();
    }

    /**
     * 最近 20 条过程意见，按记录时间倒序。
     *
     * @return array<int, array<string, mixed>>
     */
    private function recentOpinions(int $consultationId): array
    {
        return CstOpinion::query()
            ->where('consultation_id', $consultationId)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (CstOpinion $row) => $this->opinionPresenter->present($row))
            ->all();
    }

    /**
     * 本人入会链接：现签失败降级为 null；已结束 / 已取消不再签。
     */
    private function joinUrl(CstConsultation $consultation, User $operator): ?string
    {
        if (in_array($consultation->status, [
            ConsultationStatus::FINISHED->value,
            ConsultationStatus::CANCELLED->value,
        ], true)) {
            return null;
        }

        try {
            return $this->joinLinkService->link((int) $consultation->id, null, $operator)['joinUrl'];
        } catch (BusinessException $exception) {
            Log::channel('business')->warning('工作区入会链接签发失败，已降级', [
                'consultation_id' => $consultation->id,
                'operator_id' => $operator->id,
                'reason' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function message(CstConsultation $consultation): string
    {
        return match ($consultation->status) {
            ConsultationStatus::FINISHED->value => '会诊已结束，仅可查看',
            ConsultationStatus::CANCELLED->value => '会诊已取消，仅可查看',
            default => '获取成功',
        };
    }

    /**
     * 当前待确认的转交记录（详情块内 handover）。
     */
    private function pendingHandover(int $consultationId): ?CstConsultationHandover
    {
        return CstConsultationHandover::query()
            ->where('consultation_id', $consultationId)
            ->where('status', 'PENDING')
            ->orderByDesc('id')
            ->first();
    }
}
