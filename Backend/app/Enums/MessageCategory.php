<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 消息分类（msg_message.category）。
 */
enum MessageCategory: string
{
    use EnumHelpers;

    case WARNING = 'WARNING';
    case CONSULTATION = 'CONSULTATION';
    case SYSTEM = 'SYSTEM';
    case TASK = 'TASK';

    public function label(): string
    {
        return match ($this) {
            self::WARNING => '预警',
            self::CONSULTATION => '会诊',
            self::SYSTEM => '系统',
            self::TASK => '任务',
        };
    }
}
