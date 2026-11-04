<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * ICU 预警筛查状态（mon_icu_alert.status）。
 */
enum IcuAlertStatus: string
{
    use EnumHelpers;

    case PENDING = 'PENDING';
    case REVIEWING = 'REVIEWING';
    case HANDLED = 'HANDLED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => '待复核',
            self::REVIEWING => '处置中',
            self::HANDLED => '已处置',
        };
    }
}