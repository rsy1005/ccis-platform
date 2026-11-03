<?php

namespace App\Services\Bed;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Support\Context\RequestContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 床位统计查询服务（接口文档 3.4 床位监控）。
 *
 * 统计口径：
 *   - 只统计有效床位（is_effective=1，未删除）；
 *   - 占用以本地 bed_admission（status=ACTIVE）为准（决议 Q5-A），
 *     空床/待清洁/维护取 bed_bed.bed_status；
 *   - 预留床位计入总数但不出现在任何分项中；
 *   - hospitalId 与 orgId 在本平台同指机构（bed_bed 仅存 org_id），
 *     两个参数都落到 org_id 过滤。
 */
class BedStatsQueryService
{
    /**
     * 床位总览统计（接口文档 4.3.1）。
     *
     * 单条聚合 SQL 完成全部分项计数，避免逐状态多次扫表。
     *
     * @param  array{hospitalId?: string, orgId?: string}  $filters
     * @return array{totalBeds: int, occupiedCount: int, availableCount: int, cleaningCount: int, maintenanceCount: int, occupancyRate: float, updatedAt: string}
     */
    public function stats(array $filters): array
    {
        $aggregate = $this->aggregateQuery($filters)->first();

        $total = (int) $aggregate->total_beds;
        $occupied = (int) $aggregate->occupied_count;

        Log::channel('business')->info('床位总览统计查询', [
            'trace_id' => RequestContext::traceId(),
            'filters' => $filters,
            'total_beds' => $total,
        ]);

        return [
            'totalBeds' => $total,
            'occupiedCount' => $occupied,
            'availableCount' => (int) $aggregate->available_count,
            'cleaningCount' => (int) $aggregate->cleaning_count,
            'maintenanceCount' => (int) $aggregate->maintenance_count,
            // 入住率 0~1，接口文档示例保留 3 位小数
            'occupancyRate' => $total > 0 ? round($occupied / $total, 3) : 0.0,
            'updatedAt' => Carbon::now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 带过滤条件的聚合查询（selectRaw 中仅内插代码内状态常量，无用户输入）。
     *
     * @param  array{hospitalId?: string, orgId?: string}  $filters
     */
    private function aggregateQuery(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        return Bed::query()
            ->effective()
            ->when($filters['hospitalId'] ?? null, fn ($query, $value) => $query->where('org_id', $value))
            ->when($filters['orgId'] ?? null, fn ($query, $value) => $query->where('org_id', $value))
            ->selectRaw(sprintf(
                'count(*) as total_beds, '
                ."sum(case when bed_status = '%s' then 1 else 0 end) as available_count, "
                ."sum(case when bed_status = '%s' then 1 else 0 end) as cleaning_count, "
                ."sum(case when bed_status = '%s' then 1 else 0 end) as maintenance_count, "
                ."sum(case when exists (select 1 from bed_admission a where a.bed_id = bed_bed.id and a.status = '%s' and a.deleted_at is null) then 1 else 0 end) as occupied_count",
                Bed::STATUS_AVAILABLE,
                Bed::STATUS_CLEANING,
                Bed::STATUS_MAINTENANCE,
                BedAdmission::STATUS_ACTIVE
            ));
    }
}
