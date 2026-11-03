<?php

namespace App\Enums\Consultation;

use App\Enums\Concerns\EnumHelpers;

/**
 * 媒体模式（cst_consultation.media_mode）。
 *
 * 房间字段唯一写入方是会诊室；主系统只在建房调用失败时
 * 置 PLACEHOLDER + rtc_sync_status=2 作为待重试标记。
 */
enum MediaMode: string
{
    use EnumHelpers;

    case PLACEHOLDER = 'PLACEHOLDER';
    case RTC = 'RTC';

    public function label(): string
    {
        return match ($this) {
            self::PLACEHOLDER => '占位待重试',
            self::RTC => '音视频已就绪',
        };
    }
}
