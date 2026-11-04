<?php

namespace App\Services\Consultation;

use App\Models\CstOpinion;

/**
 * 会诊过程意见响应组装（接口文档 4.3.12 / 4.3.13）。
 *
 * 只读表内快照；记录人姓名取提交时快照，后续改名不影响历史。
 */
class ConsultationOpinionPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(CstOpinion $opinion): array
    {
        return [
            'id' => (string) $opinion->id,
            'consultationId' => (string) $opinion->consultation_id,
            'content' => $opinion->content,
            'voiceUrl' => $opinion->voice_url,
            'recorderId' => $opinion->recorder_id === null ? null : (string) $opinion->recorder_id,
            'recorderName' => $opinion->recorder_name,
            'recordedAt' => $opinion->recorded_at === null
                ? null
                : $opinion->recorded_at->format('Y-m-d H:i:s'),
        ];
    }
}
