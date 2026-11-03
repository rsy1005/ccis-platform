<?php

namespace App\Services\Consultation;

use App\Models\CstConsultation;

/**
 * 房间字段只读展示块（接口文档 4.3.1/4.3.2/4.3.3 的 mediaMode 一组）。
 *
 * 这些字段由会诊室直写 cst_consultation，主系统只读回显。
 */
final class ConsultationMediaFields
{
    /**
     * @return array<string, mixed>
     */
    public static function fields(CstConsultation $consultation): array
    {
        return [
            'mediaMode' => $consultation->media_mode,
            'rtcSyncStatus' => (int) $consultation->rtc_sync_status,
            'rtcStatus' => $consultation->rtc_status,
            'roomStatus' => $consultation->room_status,
            'rtcSessionId' => $consultation->rtc_session_id,
            'roomId' => $consultation->room_id,
            'rtcUrl' => $consultation->rtc_url,
        ];
    }
}
