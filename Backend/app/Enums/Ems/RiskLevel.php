<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 风险等级（ems_event.risk_level）。
 */
enum RiskLevel: string
{
    use EnumHelpers;

    case HIGH = 'HIGH';
    case MEDIUM = 'MEDIUM';
    case LOW = 'LOW';

    public function label(): string
    {
        return match ($this) {
            self::HIGH => '高',
            self::MEDIUM => '中',
            self::LOW => '低',
        };
    }
}
