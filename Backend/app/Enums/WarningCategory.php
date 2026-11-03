<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 预警分类（wrn_warning.category）。
 */
enum WarningCategory: string
{
    use EnumHelpers;

    case LAB_CRITICAL = 'LAB_CRITICAL';
    case VASOACTIVE = 'VASOACTIVE';
    case VITAL_NEWS = 'VITAL_NEWS';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::LAB_CRITICAL => '检验危急值',
            self::VASOACTIVE => '血管活性药物',
            self::VITAL_NEWS => '体征预警',
            self::OTHER => '其他',
        };
    }
}
