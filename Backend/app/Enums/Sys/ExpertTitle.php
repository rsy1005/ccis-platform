<?php

namespace App\Enums\Sys;

use App\Enums\Concerns\EnumHelpers;

/**
 * 专家职称（expert.title）。
 */
enum ExpertTitle: string
{
    use EnumHelpers;

    case CHIEF = 'CHIEF';
    case DEPUTY_CHIEF = 'DEPUTY_CHIEF';
    case ATTENDING = 'ATTENDING';
    case RESIDENT = 'RESIDENT';
    case NURSE_PRACTITIONER = 'NURSE_PRACTITIONER';

    public function label(): string
    {
        return match ($this) {
            self::CHIEF => '主任医师',
            self::DEPUTY_CHIEF => '副主任医师',
            self::ATTENDING => '主治医师',
            self::RESIDENT => '住院医师',
            self::NURSE_PRACTITIONER => '主任护师',
        };
    }
}
