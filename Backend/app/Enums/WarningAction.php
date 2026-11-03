<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 预警处置动作（接口文档 02 §4.1.4）。
 */
enum WarningAction: string
{
    use EnumHelpers;

    case ACKNOWLEDGE = 'ACKNOWLEDGE';
    case PROCESS = 'PROCESS';
    case CLOSE = 'CLOSE';
    case ESCALATE = 'ESCALATE';
    case IGNORE = 'IGNORE';

    public function label(): string
    {
        return match ($this) {
            self::ACKNOWLEDGE => '确认',
            self::PROCESS => '开始处理',
            self::CLOSE => '闭环',
            self::ESCALATE => '升级',
            self::IGNORE => '忽略',
        };
    }
}
