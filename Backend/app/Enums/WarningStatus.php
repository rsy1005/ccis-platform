<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 预警处理状态（wrn_warning.status）。
 */
enum WarningStatus: string
{
    use EnumHelpers;

    case PENDING = 'PENDING';
    case PROCESSING = 'PROCESSING';
    case HANDLED = 'HANDLED';
    case IGNORED = 'IGNORED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => '待处置',
            self::PROCESSING => '处理中',
            self::HANDLED => '已闭环',
            self::IGNORED => '已忽略',
        };
    }

    /**
     * 是否已结束（闭环或忽略），用于处置完成率统计。
     */
    public function isFinished(): bool
    {
        return $this->is(self::HANDLED, self::IGNORED);
    }
}
