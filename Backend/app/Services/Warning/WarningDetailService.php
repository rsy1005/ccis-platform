<?php

namespace App\Services\Warning;

use App\Models\BizTimeline;
use App\Models\SysAttachment;
use App\Models\WrnWarning;

/**
 * 预警详情（接口文档 02 §4.1.3）。
 *
 * 台账全部契约字段 + 患者摘要 + 触发指标/阈值 + 处置时间轴（只追加）+ 当前可执行动作。
 */
class WarningDetailService
{
    public function __construct(private readonly WarningStateMachine $stateMachine) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(string $id): array
    {
        $warning = WrnWarning::query()
            ->with([
                'patient:id,patient_no,name,gender,age',
                'organization:id,name',
                'department:id,name',
            ])
            ->findOrFail($id);

        return [
            'id' => (string) $warning->id,
            'warningNo' => $warning->warning_no,
            'severity' => $warning->severity?->value,
            'category' => $warning->category?->value,
            'warningName' => $warning->warning_name,
            'patient' => $this->patientSummary($warning),
            'triggerMetric' => $warning->trigger_metric,
            'triggerValue' => $warning->trigger_value,
            'threshold' => $warning->threshold,
            'status' => $warning->status?->value,
            'handlerName' => $warning->handler_name,
            'triggeredAt' => $warning->triggered_at?->format('Y-m-d H:i:s'),
            'handledAt' => $warning->handled_at?->format('Y-m-d H:i:s'),
            'description' => $warning->description,
            'attachmentUrls' => $this->attachmentUrls($warning->id),
            'timeline' => $this->timeline($warning->id),
            'actions' => $warning->status === null ? [] : $this->stateMachine->availableActions($warning->status),
            'version' => (int) $warning->version,
            'updatedAt' => $warning->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function patientSummary(WrnWarning $warning): array
    {
        return [
            'patientId' => $warning->patient_id !== null ? (string) $warning->patient_id : null,
            'patientNo' => $warning->patient?->patient_no,
            'name' => $warning->patient?->name,
            'gender' => $warning->patient?->gender,
            'age' => $warning->patient?->age,
            'bedNo' => $warning->bed_no,
        ];
    }

    /**
     * 处置附件 URL（只存 URL，不代理文件）。
     *
     * @return array<int, string>
     */
    private function attachmentUrls(int $warningId): array
    {
        return SysAttachment::query()
            ->where('biz_type', 'WRN_ACTION')
            ->where('biz_id', $warningId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('url')
            ->all();
    }

    /**
     * 处置时间轴，只追加不修改。
     *
     * @return array<int, array<string, mixed>>
     */
    private function timeline(int $warningId): array
    {
        return BizTimeline::query()
            ->where('owner_type', 'WARNING')
            ->where('owner_id', $warningId)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->map(fn (BizTimeline $item): array => [
                'action' => $item->action,
                'fromStatus' => $item->from_status,
                'toStatus' => $item->to_status,
                'operatorName' => $item->operator_name,
                'content' => $item->content,
                'occurredAt' => $item->occurred_at?->format('Y-m-d H:i:s'),
            ])
            ->all();
    }
}
