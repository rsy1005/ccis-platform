<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 预警严重程度（wrn_warning.severity）。
 */
enum WarningSeverity: string
{
    use EnumHelpers;

    case CRITICAL = 'CRITICAL';
    case MAJOR = 'MAJOR';
    case MINOR = 'MINOR';

    public function label(): string
    {
        return match ($this) {
            self::CRITICAL => '高危',
            self::MAJOR => '中危',
            self::MINOR => '低危',
        };
    }

    /**
     * ESCALATE 升级：MINOR → MAJOR → CRITICAL，CRITICAL 已到顶返回 null。
     */
    public function escalate(): ?self
    {
        return match ($this) {
            self::MINOR => self::MAJOR,
            self::MAJOR => self::CRITICAL,
            self::CRITICAL => null,
        };
    }
}
