<?php

namespace App\Enums\Consultation;

use App\Enums\Concerns\EnumHelpers;

/**
 * 应接单时限状态（cst_consultation.sla_status）。
 *
 * 判定口径见 99-枚举与状态码：
 * WARNING = 已等待 >= 80% confirm_limit_minutes；OVERDUE = >= 100%；
 * 接单后固定回 NORMAL。查询时实时计算，不回写库；
 * 落库值由定时任务维护，供大屏与统计使用。
 */
enum SlaStatus: string
{
    use EnumHelpers;

    case NORMAL = 'NORMAL';
    case WARNING = 'WARNING';
    case OVERDUE = 'OVERDUE';

    public function label(): string
    {
        return match ($this) {
            self::NORMAL => '正常',
            self::WARNING => '接近超时',
            self::OVERDUE => '已超时',
        };
    }

    /**
     * 按已等待秒数与应接单时限计算。
     */
    public static function fromWaiting(int $waitingSeconds, ?int $limitMinutes, bool $accepted): self
    {
        if ($accepted || $limitMinutes === null || $limitMinutes <= 0) {
            return self::NORMAL;
        }

        $limitSeconds = $limitMinutes * 60;

        return match (true) {
            $waitingSeconds >= $limitSeconds => self::OVERDUE,
            $waitingSeconds >= (int) ($limitSeconds * 0.8) => self::WARNING,
            default => self::NORMAL,
        };
    }
}
