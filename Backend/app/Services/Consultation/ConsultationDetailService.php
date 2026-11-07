<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;

/**
 * 会诊单详情查询（接口文档 4.3.3）。
 *
 * 只读一次主表 + 预加载患者/队列/医生，不返回参与人/意见/素材；
 * 房间字段由会诊室写入，这里只读回显。
 */
class ConsultationDetailService
{
    /**
     * 详情需要的列：剔除 ext_response（外部响应原文）、join_token / owner_token
     * （票据只随现签接口下发，详情不外泄）。
     */
    private const COLUMNS = [
        'id', 'consult_no', 'title', 'status', 'source', 'patient_id', 'event_id',
        'applicant_id', 'applicant_org_id', 'applicant_dept_id',
        'target_org_id', 'target_dept_id', 'target_doctor_id',
        'queue_id', 'assignment_status', 'assignee_id', 'assigned_at',
        'sla_deadline', 'sla_status',
        'media_mode', 'rtc_sync_status', 'rtc_status', 'room_status',
        'rtc_session_id', 'room_id', 'rtc_url', 'version', 'created_at', 'updated_at',
    ];

    public function __construct(private readonly ConsultationDetailPresenter $presenter) {}

    /**
     * @return array<string, mixed>
     */
    public function detail(int $id): array
    {
        $consultation = CstConsultation::query()
            ->where('biz_category', 'CONSULT')
            ->select(self::COLUMNS)
            ->with([
                'patient:id,patient_no,name,gender,age,stage,patient_type,identity_status',
                'dutyQueue',
                'targetDoctor:id,name',
                'assignee:id,name',
            ])
            ->find($id);

        if ($consultation === null) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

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
