<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 患者身份状态（pat_patient.identity_status）。
 */
enum IdentityStatus: string
{
    use EnumHelpers;

    /** 正式档案 */
    case FORMAL = 'FORMAL';

    /** 临时待确认 */
    case PENDING = 'PENDING';

    /** 已关联正式档案 */
    case LINKED = 'LINKED';

    public function label(): string
    {
        return match ($this) {
            self::FORMAL => '正式',
            self::PENDING => '临时待确认',
            self::LINKED => '已关联正式档案',
        };
    }
}
