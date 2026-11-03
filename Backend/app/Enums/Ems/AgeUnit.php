<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 年龄单位（pat_patient.age_unit）。
 */
enum AgeUnit: string
{
    use EnumHelpers;

    case YEAR = 'YEAR';
    case MONTH = 'MONTH';
    case DAY = 'DAY';

    public function label(): string
    {
        return match ($this) {
            self::YEAR => '岁',
            self::MONTH => '月',
            self::DAY => '天',
        };
    }
}
