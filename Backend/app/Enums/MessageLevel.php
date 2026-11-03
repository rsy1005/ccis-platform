<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 消息级别（msg_message.level）。
 */
enum MessageLevel: string
{
    use EnumHelpers;

    case I = 'I';
    case II = 'II';
    case III = 'III';
    case NONE = 'NONE';

    public function label(): string
    {
        return match ($this) {
            self::I => 'I 级',
            self::II => 'II 级',
            self::III => 'III 级',
            self::NONE => '无级别',
        };
    }
}
