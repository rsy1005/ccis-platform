<?php

namespace App\Enums\Consultation;

use App\Enums\Concerns\EnumHelpers;

/**
 * 承接状态（cst_consultation.assignment_status，差异清单 11）。
 *
 * 管「谁在负责」，与会诊状态 cst_consultation.status 分离；
 * 接单只写承接状态，不等同于开始会诊。
 */
enum AssignmentStatus: string
{
    use EnumHelpers;

    case PENDING = 'PENDING';
    case ACCEPTED = 'ACCEPTED';
    case TRANSFERRING = 'TRANSFERRING';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => '待接单',
            self::ACCEPTED => '已接单',
            self::TRANSFERRING => '转交待确认',
        };
    }
}
