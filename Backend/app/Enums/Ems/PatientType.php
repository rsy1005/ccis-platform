<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 患者类型（pat_patient.patient_type）。
 */
enum PatientType: string
{
    use EnumHelpers;

    case FORMAL = 'FORMAL';
    case TEMP = 'TEMP';

    public function label(): string
    {
        return match ($this) {
            self::FORMAL => '正式',
            self::TEMP => '临时',
        };
    }
}
