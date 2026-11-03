<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\SlaStatus;
use App\Models\CstConsultation;
use App\Models\SysDutyQueue;
use App\Models\User;
use App\Support\Security\Masker;
use Illuminate\Support\Carbon;

/**
 * 承接块组装（接口文档 4.3.1/4.3.2/4.3.3 的 assignment 对象）。
 *
 * waitingSeconds：待接单自 created_at 起算；接单后冻结在 assigned_at - created_at
 * （4.3.3 示例口径）。slaStatus 查询时实时计算，不回写库；
 * 落库 sla_status 由定时任务维护，供大屏与统计使用。
 */
class AssignmentPresenter
{
    public function __construct(
        private readonly DutyQueueResolver $resolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(CstConsultation $consultation, ?SysDutyQueue $queue, ?User $fallbackDoctor): array
    {
        $status = $consultation->assignment_status;
        $accepted = $status !== AssignmentStatus::PENDING->value;

        $waitingSeconds = $this->waitingSeconds($consultation, $accepted);

        return [
            'status' => $status,
            'assigneeId' => $consultation->assignee_id === null ? null : (string) $consultation->assignee_id,
            'assigneeName' => $consultation->assignee?->name,
            'queueId' => $queue === null ? null : (string) $queue->id,
            'queueName' => $queue?->name,
            'fallbackDoctorId' => $fallbackDoctor === null ? null : (string) $fallbackDoctor->id,
            'fallbackDoctorName' => $fallbackDoctor?->name,
            'fallbackDoctorPhone' => $fallbackDoctor === null ? null : Masker::phone($fallbackDoctor->phone),
            'assignedAt' => $this->datetime($consultation->assigned_at),
            'slaDeadline' => $this->datetime($consultation->sla_deadline),
            'waitingSeconds' => $waitingSeconds,
            'slaStatus' => SlaStatus::fromWaiting(
                $waitingSeconds,
                $queue?->confirm_limit_minutes,
                $accepted
            )->value,
        ];
    }

    private function waitingSeconds(CstConsultation $consultation, bool $accepted): int
    {
        $end = $accepted && $consultation->assigned_at !== null
            ? $consultation->assigned_at
            : Carbon::now();

        if ($consultation->created_at === null) {
            return 0;
        }

        return max(0, (int) $consultation->created_at->diffInSeconds($end, false));
    }

    private function datetime($value): ?string
    {
        return $value === null ? null : $value->format('Y-m-d H:i:s');
    }
}
