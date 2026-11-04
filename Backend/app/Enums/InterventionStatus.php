<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 干预记录状态（mon_intervention.status）。
 */
enum InterventionStatus: string
{
    use EnumHelpers;

    case PENDING = 'PENDING';
    case REVIEWED = 'REVIEWED';
    case ARCHIVED = 'ARCHIVED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => '待处理',
            self::REVIEWED => '已处理',
            self::ARCHIVED => '已归档',
        };
    }
}