<?php

namespace App\Services\Consultation;

use App\Models\BizTimeline;
use App\Models\CstConsultation;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 会诊服务时间线写入（biz_timeline）。
 *
 * owner_type 固定 CONSULTATION；只追加不修改。
 * 操作人姓名取当前登录用户快照，后续改名不影响历史留痕。
 */
class ConsultationTimelineWriter
{
    public function record(
        CstConsultation $consultation,
        string $action,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?string $content = null,
        ?User $operator = null,
    ): void {
        BizTimeline::query()->create([
            'owner_type' => 'CONSULTATION',
            'owner_id' => $consultation->id,
            'patient_id' => $consultation->patient_id,
            'org_id' => $consultation->target_org_id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'content' => $content,
            'operator_id' => $operator?->id,
            'operator_name' => $operator?->name,
            'occurred_at' => Carbon::now(),
            'created_at' => Carbon::now(),
        ]);
    }
}
