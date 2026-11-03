<?php

namespace App\Services\Consultation;

use App\Models\CstConsultation;

/**
 * 发起会诊响应组装（接口文档 4.3.2）。
 *
 * 房间字段一律读会诊室写入后的库值，不由主系统回写；
 * ownerJoinUrl 只随本次响应使用（一次性 ticket），不落库。
 */
class ConsultationCreatePresenter
{
    public function __construct(
        private readonly AssignmentPresenter $assignmentPresenter,
        private readonly DutyQueueResolver $queueResolver,
    ) {}

    /**
     * @param  array<string, mixed>|null  $roomResponse  会诊室建房响应原文，失败时为 null
     * @return array<string, mixed>
     */
    public function present(CstConsultation $consultation, ?array $roomResponse, bool $reused): array
    {
        $queue = $consultation->dutyQueue;
        $fallbackDoctor = $queue === null
            ? null
            : ($this->queueResolver->fallbackDoctorsForQueues([$queue])[(int) $queue->id] ?? null);

        return [
            'id' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'title' => $consultation->title,
            'status' => $consultation->status,
            'source' => $consultation->source,
            'patientId' => $this->id($consultation->patient_id),
            'eventId' => $this->id($consultation->event_id),
            'targetOrgId' => $this->id($consultation->target_org_id),
            'targetDeptId' => $this->id($consultation->target_dept_id),
            'targetDoctorId' => $this->id($consultation->target_doctor_id),
            'mediaMode' => $consultation->media_mode,
            'rtcSyncStatus' => (int) $consultation->rtc_sync_status,
            'rtcStatus' => $consultation->rtc_status,
            'rtcSessionId' => $consultation->rtc_session_id,
            'roomId' => $consultation->room_id,
            'roomStatus' => $consultation->room_status,
            'ownerJoinUrl' => $roomResponse['ownerJoinUrl'] ?? null,
            'assignment' => $this->assignmentPresenter->present($consultation, $queue, $fallbackDoctor),
            'reused' => $reused,
            'version' => (int) $consultation->version,
            'createdAt' => optional($consultation->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    private function id(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
