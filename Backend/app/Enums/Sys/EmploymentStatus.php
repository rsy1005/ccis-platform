<?php

namespace App\Enums\Sys;

use App\Enums\Concerns\EnumHelpers;

/**
 * 在职状态（sys_user.employment_status）。
 */
enum EmploymentStatus: string
{
    use EnumHelpers;

    case ACTIVE = 'ACTIVE';
    case RESIGNED = 'RESIGNED';
    case RETIRED = 'RETIRED';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => '在职',
            self::RESIGNED => '离职',
            self::RETIRED => '退休',
        };
    }
}
