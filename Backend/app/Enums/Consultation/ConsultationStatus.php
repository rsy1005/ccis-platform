<?php

namespace App\Enums\Consultation;

use App\Enums\Concerns\EnumHelpers;

/**
 * 会诊状态（cst_consultation.status）。
 *
 * 管诊疗进展；承接状态见 AssignmentStatus，两者独立返回、独立筛选。
 */
enum ConsultationStatus: string
{
    use EnumHelpers;

    case WAITING = 'WAITING';
    case ACCEPTED = 'ACCEPTED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case FINISHED = 'FINISHED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::WAITING => '待接诊',
            self::ACCEPTED => '已接诊',
            self::IN_PROGRESS => '进行中',
            self::FINISHED => '已结束',
            self::CANCELLED => '已取消',
        };
    }
}
