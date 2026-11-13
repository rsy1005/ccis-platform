<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;
use App\Models\User;

/**
 * 会诊单详情查询（接口文档 4.3.3）。
 *
 * 只读一次主表 + 预加载患者/队列/医生，不返回参与人/意见/素材；
 * 房间字段由会诊室写入，这里只读回显。
 *
 * 访问控制与 4.3.9 / 4.3.28 共用 ConsultationAccessPolicy：参与人可读，
 * 管理员可读（只读巡查），其余 403。此前的「任何登录用户都能读任意会诊详情」
 * 与工作区的严格校验互相矛盾，同一条会诊一半打得开一半 403。
 */
class ConsultationDetailService
{
    /**
     * 详情需要的列：剔除 ext_response（外部响应原文）、join_token / owner_token
     * （票据只随现签接口下发，详情不外泄）。
     *
     * 备注、结论、开始/结束时间属于详情页要展示的业务字段；
     * deleted_at 用于已取消会诊回显取消时间。
     */
    private const COLUMNS = [
        'id', 'consult_no', 'title', 'status', 'source', 'patient_id', 'event_id',
        'applicant_id', 'applicant_org_id', 'applicant_dept_id',
        'target_org_id', 'target_dept_id', 'target_doctor_id',
        'queue_id', 'assignment_status', 'assignee_id', 'assigned_at',
        'sla_deadline', 'sla_status',
        'media_mode', 'rtc_sync_status', 'rtc_status', 'room_status',
        'rtc_session_id', 'room_id', 'rtc_url',
        'remark', 'conclusion', 'started_at', 'finished_at', 'deleted_at',
        'version', 'created_at', 'updated_at',
    ];

    public function __construct(
        private readonly ConsultationDetailPresenter $presenter,
        private readonly ConsultationAccessPolicy $accessPolicy,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function detail(int $id, User $operator): array
    {
        // 取消会诊是软删，详情仍要允许查看取消单（4.3.28 已结束/已取消仅可查看）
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

        $this->accessPolicy->assertCanView($consultation, $operator, '您不是该会诊的参与人，无权查看该会诊');

        return $this->presenter->present($consultation, $this->pendingHandover($id));
    }

    /**
     * 当前待确认的转交记录；无转交时详情返回 handover=null。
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
