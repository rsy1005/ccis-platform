<?php

namespace App\Services\Consultation;

use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;

/**
 * 会诊单详情响应组装（接口文档 4.3.3）。
 *
 * 职责只有「组装」：不做查询判断、不做权限、不回写。
 * 参与人/意见/素材不进详情，走独立分页接口。
 */
class ConsultationDetailPresenter
{
    public function __construct(
        private readonly AssignmentPresenter $assignmentPresenter,
        private readonly DutyQueueResolver $queueResolver,
        private readonly ConsultationNameLookup $names,
        private readonly HandoverPresenter $handoverPresenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(CstConsultation $consultation, ?CstConsultationHandover $handover): array
    {
        $queue = $consultation->dutyQueue;
        $fallbackDoctor = $queue === null
            ? null
            : ($this->queueResolver->fallbackDoctorsForQueues([$queue])[(int) $queue->id] ?? null);

        $users = $this->names->users([
            $consultation->applicant_id,
            $consultation->target_doctor_id,
            $consultation->assignee_id,
            $handover?->from_doctor_id,
            $handover?->to_doctor_id,
            $handover?->created_by,
            $fallbackDoctor?->id,
        ]);
        $orgNames = $this->names->organizations([
            $consultation->applicant_org_id,
            $consultation->target_org_id,
        ]);
        $deptNames = $this->names->departments([
            $consultation->applicant_dept_id,
            $consultation->target_dept_id,
        ]);
        $queueNames = $this->names->queues([$handover?->to_queue_id]);

        return [
            'id' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'title' => $consultation->title,
            'status' => $consultation->status,
            'source' => $consultation->source,
            'patient' => $this->patient($consultation),
            'applicantOrgId' => $this->id($consultation->applicant_org_id),
            'applicantOrgName' => $this->name($orgNames, $consultation->applicant_org_id),
            'applicantDeptName' => $this->name($deptNames, $consultation->applicant_dept_id),
            'applicantName' => $this->userName($users, $consultation->applicant_id),
            'targetOrgId' => $this->id($consultation->target_org_id),
            'targetOrgName' => $this->name($orgNames, $consultation->target_org_id),
            'targetDeptId' => $this->id($consultation->target_dept_id),
            'targetDeptName' => $this->name($deptNames, $consultation->target_dept_id),
            'targetDoctorId' => $this->id($consultation->target_doctor_id),
            'targetDoctorName' => $this->userName($users, $consultation->target_doctor_id),
            'remark' => $consultation->remark,
            ...ConsultationMediaFields::fields($consultation),
            'assignment' => $this->assignmentPresenter->present($consultation, $queue, $fallbackDoctor),
            'handover' => $handover === null
                ? null
                : $this->handoverPresenter->present($handover, $users, $queueNames),
            'conclusion' => $consultation->conclusion,
            'startedAt' => $this->datetime($consultation->started_at),
            'finishedAt' => $this->datetime($consultation->finished_at),
            'cancelledAt' => $this->datetime($consultation->deleted_at),
            'version' => (int) $consultation->version,
            'createdAt' => optional($consultation->created_at)->format('Y-m-d H:i:s'),
            'updatedAt' => optional($consultation->updated_at)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 患者摘要；临时身份时 identityStatus=PENDING，供页面渲染「身份待确认」。
     *
     * @return array<string, mixed>|null
     */
    private function patient(CstConsultation $consultation): ?array
    {
        $patient = $consultation->patient;

        if ($patient === null) {
            return null;
        }

        return [
            'id' => (string) $patient->id,
            'patientNo' => $patient->patient_no,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'age' => $patient->age === null ? null : (int) $patient->age,
            'stage' => $patient->stage,
            'patientType' => $patient->patient_type,
            'identityStatus' => $patient->identity_status,
        ];
    }

    /**
     * @param  array<int, string>  $names
     */
    private function name(array $names, mixed $id): ?string
    {
        return $id === null ? null : ($names[(int) $id] ?? null);
    }

    /**
     * 用户映射存的是模型（兜底医生要取手机号脱敏），不能按字符串映射取。
     *
     * @param  array<int, \App\Models\User>  $users
     */
    private function userName(array $users, mixed $id): ?string
    {
        return $id === null ? null : ($users[(int) $id]->name ?? null);
    }

    /**
     * 时间统一输出 Y-m-d H:i:s；未写入时返回 null。
     */
    private function datetime(mixed $value): ?string
    {
        return $value === null ? null : $value->format('Y-m-d H:i:s');
    }

    private function id(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
