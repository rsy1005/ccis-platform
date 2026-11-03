<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 急救事件来源。数据库检查约束只允许 EXT_120 / MANUAL / HIS。
 */
enum EventSource: string
{
    use EnumHelpers;

    case MANUAL = 'MANUAL';
    case EXT_120 = 'EXT_120';
    case HIS = 'HIS';

    public function label(): string
    {
        return match ($this) {
            self::MANUAL => '手工',
            self::EXT_120 => '120 系统',
            self::HIS => 'HIS',
        };
    }
}
