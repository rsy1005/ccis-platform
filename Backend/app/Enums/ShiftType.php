<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 班组班次类型（接口文档 01 §4.5.3 班组排班查询）。
 */
enum ShiftType: string
{
    use EnumHelpers;

    case DAY = 'DAY';
    case NIGHT = 'NIGHT';
    case MIDDLE = 'MIDDLE';
    case FULL = 'FULL';

    public function label(): string
    {
        return match ($this) {
            self::DAY => '白班',
            self::NIGHT => '夜班',
            self::MIDDLE => '中班',
            self::FULL => '全天',
        };
    }
}
