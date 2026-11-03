<?php

namespace App\Services\Warning;

use Carbon\CarbonImmutable;

/**
 * 预警统计周期（当前周期 + 用于环比的上一个等长周期）。
 */
final class WarningPeriod
{
    public function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly CarbonImmutable $previousStart,
        public readonly CarbonImmutable $previousEnd,
        public readonly string $label,
    ) {}
}
