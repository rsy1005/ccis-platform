<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 性别（pat_patient.gender）。
 */
enum Gender: string
{
    use EnumHelpers;

    case MALE = 'MALE';
    case FEMALE = 'FEMALE';
    case UNKNOWN = 'UNKNOWN';

    public function label(): string
    {
        return match ($this) {
            self::MALE => '男',
            self::FEMALE => '女',
            self::UNKNOWN => '未知',
        };
    }
}
