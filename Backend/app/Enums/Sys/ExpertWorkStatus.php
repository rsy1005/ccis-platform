<?php

namespace App\Enums\Sys;

use App\Enums\Concerns\EnumHelpers;

/**
 * 专家工作状态（expert.work_status）。
 */
enum ExpertWorkStatus: string
{
    use EnumHelpers;

    case FREE = 'FREE';
    case BUSY = 'BUSY';

    public function label(): string
    {
        return match ($this) {
            self::FREE => '空闲',
            self::BUSY => '繁忙',
        };
    }
}
