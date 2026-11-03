<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 患者来源（pat_patient.source）。
 */
enum PatientSource: string
{
    use EnumHelpers;

    case MANUAL = 'MANUAL';
    case EXT_120 = 'EXT_120';
    case HIS = 'HIS';
    case EMR = 'EMR';
    case PREHOSPITAL = 'PREHOSPITAL';

    public function label(): string
    {
        return match ($this) {
            self::MANUAL => '手工',
            self::EXT_120 => '120 系统',
            self::HIS => 'HIS',
            self::EMR => 'EMR',
            self::PREHOSPITAL => '院前',
        };
    }
}
