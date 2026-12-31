<?php

namespace App\Services\Quality\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * 质控问题时间范围过滤（统计与导出共用）。
 */
class IssueTimeRange
{
    /**
     * 按 created_at 落 [start 00:00:00, end 23:59:59] 过滤。
     *
     * @param  Builder<\App\Models\QualityIssue>  $query
     * @return Builder<\App\Models\QualityIssue>
     */
    public static function apply(Builder $query, string $start, string $end): Builder
    {
        return $query->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59']);
    }
}
