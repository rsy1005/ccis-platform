<?php

namespace App\Services\Consultation;

use App\Models\CstConsultationHandover;

/**
 * 转交记录展示块（接口文档 4.3.24 字段口径）。
 *
 * 4.3.3 详情的 handover 块复用同一套字段：无待确认转交时为 null，
 * 有则渲染当前 PENDING 的那条（同一会诊同时只允许一条 PENDING）。
 */
class HandoverPresenter
{
    /**
     * @param  array<int, \App\Models\User>  $users  用户 ID => 模型
     * @param  array<int, string>  $queueNames  队列 ID => 名称
     * @return array<string, mixed>
     */
    public function present(CstConsultationHandover $handover, array $users, array $queueNames): array
    {
        return [
            'id' => (string) $handover->id,
            'status' => $handover->status,
            'fromDoctorId' => $this->id($handover->from_doctor_id),
            'fromDoctorName' => $this->name($users, $handover->from_doctor_id),
            'toDoctorId' => $this->id($handover->to_doctor_id),
            'toDoctorName' => $this->name($users, $handover->to_doctor_id),
            'toQueueId' => $this->id($handover->to_queue_id),
            'toQueueName' => $handover->to_queue_id === null ? null : ($queueNames[(int) $handover->to_queue_id] ?? null),
            'reason' => $handover->reason,
            'rejectReason' => $handover->reject_reason,
            'createdBy' => $this->id($handover->created_by),
            'createdByName' => $this->name($users, $handover->created_by),
            'createdAt' => optional($handover->created_at)->format('Y-m-d H:i:s'),
            'handledAt' => optional($handover->handled_at)->format('Y-m-d H:i:s'),
            'expiresAt' => optional($handover->expires_at)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param  array<int, \App\Models\User>  $users
     */
    private function name(array $users, mixed $userId): ?string
    {
        return $userId === null ? null : ($users[(int) $userId]->name ?? null);
    }

    private function id(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
