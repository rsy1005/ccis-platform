<?php

namespace App\Enums\Consultation;

use App\Enums\Concerns\EnumHelpers;

/**
 * 会诊来源（cst_consultation.source）。
 *
 * 与 sys_duty_queue.source 的取值域一致（队列多一个 ALL 表示不限来源）。
 */
enum ConsultationSource: string
{
    use EnumHelpers;

    case AMBULANCE = 'AMBULANCE';
    case GRASSROOTS = 'GRASSROOTS';
    case HOSPITAL = 'HOSPITAL';
    case EMERGENCY = 'EMERGENCY';

    public function label(): string
    {
        return match ($this) {
            self::AMBULANCE => '救护车',
            self::GRASSROOTS => '基层机构',
            self::HOSPITAL => '医院',
            self::EMERGENCY => '急诊',
        };
    }
}
