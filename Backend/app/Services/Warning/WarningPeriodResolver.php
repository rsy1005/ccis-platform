<?php

namespace App\Services\Warning;

use Carbon\CarbonImmutable;

/**
 * 预警统计周期解析（接口文档 02 §4.1.1）。
 *
 * 7d / 30d 均含今天；custom 按 [startDate 00:00:00, endDate 23:59:59]；
 * 环比周期取紧邻其前的等长区间。
 */
class WarningPeriodResolver
{
    public function resolve(?string $period, ?string $startDate, ?string $endDate): WarningPeriod
    {
        $period = $period ?: '7d';

        if ($period === 'custom') {
            $start = CarbonImmutable::parse((string) $startDate)->startOfDay();
            $end = CarbonImmutable::parse((string) $endDate)->endOfDay();
            $label = $start->toDateString().' ~ '.$end->toDateString();
        } else {
            $days = $period === '30d' ? 30 : 7;
            $today = CarbonImmutable::now();
            $start = $today->subDays($days - 1)->startOfDay();
            $end = $today->endOfDay();
            $label = '近 '.$days.' 天';
        }

        $days = (int) $start->diffInDays($end->startOfDay()) + 1;

        return new WarningPeriod(
            $start,
            $end,
            $start->subDays($days)->startOfDay(),
            $start->subDay()->endOfDay(),
            $label,
        );
    }
}
