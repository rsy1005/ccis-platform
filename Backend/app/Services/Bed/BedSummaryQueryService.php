<?php

namespace App\Services\Bed;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Support\Context\RequestContext;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 床位汇总查询服务（接口文档 4.3.2 医院汇总 / 4.3.3 科室汇总）。
 *
 * 汇总口径与总览统计一致：有效床位（is_effective=1）、
 * 占用以 bed_admission（status=ACTIVE）为准。
 * hospitalId 与 orgId 在本平台同指机构（bed_bed 仅存 org_id）。
 * 聚合行在 PHP 侧映射为接口文档字段（含入住率计算），SQL 只出原始计数。
 */
class BedSummaryQueryService
{
    /**
     * 医院床位汇总（4.3.2）。少量数据不分页，全量返回。
     *
     * @param  array{keyword?: string, orgId?: string}  $filters
     * @return array{list: array<int, array<string, mixed>>, total: int, updatedAt: string}
     */
    public function hospitals(array $filters): array
    {
        $rows = $this->aggregateBeds($filters)
            // pgsql 的 HAVING 不认 SELECT 别名，须用分组列本身（sqlite 两者皆可）
            ->when(LikePattern::contains($filters['keyword'] ?? null), fn ($q, $p) => $q->having('o.name', 'like', $p))
            ->groupBy('o.id', 'o.name')
            ->orderBy('o.sort_no')
            ->orderBy('o.id')
            ->get();

        Log::channel('business')->info('医院床位汇总查询', [
            'trace_id' => RequestContext::traceId(),
            'filters' => $filters,
            'hospitals' => $rows->count(),
        ]);

        return [
            'list' => $rows->map(fn (object $row) => [
                'hospitalId' => (string) $row->hospital_id,
                'hospitalName' => $row->hospital_name,
                'total' => (int) $row->total_beds,
                'occupied' => (int) $row->occupied_count,
                'available' => (int) $row->available_count,
                'occupancyRate' => $this->rate((int) $row->occupied_count, (int) $row->total_beds),
            ])->values()->all(),
            'total' => $rows->count(),
            'updatedAt' => Carbon::now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 科室床位汇总（4.3.3）。分页在聚合结果上做：行数以科室数为上界，
     * 不属于大表全量扫描（接口文档示例规模为几十行）。
     *
     * @param  array{keyword?: string, hospitalId?: string, orgId?: string, pageNum: int, pageSize: int}  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, array<string, mixed>>}
     */
    public function departments(array $filters): array
    {
        $rows = $this->aggregateBeds($filters, withDept: true)
            // pgsql 的 HAVING 不认 SELECT 别名，须用分组列本身（sqlite 两者皆可）
            ->when(LikePattern::contains($filters['keyword'] ?? null), fn ($q, $p) => $q->having('d.name', 'like', $p))
            ->groupBy('d.id', 'd.name', 'o.id', 'o.name')
            ->orderBy('d.org_id')
            ->orderBy('d.sort_no')
            ->orderBy('d.id')
            ->get();

        Log::channel('business')->info('科室床位汇总查询', [
            'trace_id' => RequestContext::traceId(),
            'filters' => $filters,
            'departments' => $rows->count(),
        ]);

        $list = $rows->map(fn (object $row) => [
            'deptId' => (string) $row->dept_id,
            'deptName' => $row->dept_name,
            'hospitalId' => $row->hospital_id !== null ? (string) $row->hospital_id : null,
            'hospitalName' => $row->hospital_name,
            'totalBeds' => (int) $row->total_beds,
            'occupiedCount' => (int) $row->occupied_count,
            'reservedCount' => (int) $row->reserved_count,
            'availableCount' => (int) $row->available_count,
            'occupancyRate' => $this->rate((int) $row->occupied_count, (int) $row->total_beds),
        ])->values();

        $page = new Paginator(
            $list->slice(($filters['pageNum'] - 1) * $filters['pageSize'], $filters['pageSize'])->values(),
            $list->count(),
            $filters['pageSize'],
            $filters['pageNum']
        );

        return PageResult::from($page);
    }

    /**
     * 聚合查询公共构造：机构/科室名称 leftJoin（主数据缺失时床位行不丢）。
     *
     * @param  array<string, mixed>  $filters
     */
    private function aggregateBeds(array $filters, bool $withDept = false): \Illuminate\Database\Eloquent\Builder
    {
        return Bed::query()
            ->effective()
            ->when($filters['hospitalId'] ?? $filters['orgId'] ?? null, fn ($q, $v) => $q->where('bed_bed.org_id', $v))
            ->leftJoin('org_organization as o', fn ($join) => $join->on('o.id', '=', 'bed_bed.org_id')->whereNull('o.deleted_at'))
            ->when($withDept, fn ($query) => $query->leftJoin('org_department as d', fn ($join) => $join->on('d.id', '=', 'bed_bed.dept_id')->whereNull('d.deleted_at')))
            ->selectRaw(sprintf(
                'o.id as hospital_id, o.name as hospital_name, count(*) as total_beds, %s as occupied_count, %s, %s%s',
                $this->occupiedExists(),
                sprintf(
                    "sum(case when bed_bed.bed_status = '%s' then 1 else 0 end) as reserved_count",
                    Bed::STATUS_RESERVED
                ),
                sprintf(
                    "sum(case when bed_bed.bed_status = '%s' then 1 else 0 end) as available_count",
                    Bed::STATUS_AVAILABLE
                ),
                $withDept ? ', d.id as dept_id, d.name as dept_name' : ''
            ));
    }

    /** 在床占用的 exists 计数片段（仅内插代码内常量，无用户输入） */
    private function occupiedExists(): string
    {
        return sprintf(
            "sum(case when exists (select 1 from bed_admission a where a.bed_id = bed_bed.id and a.status = '%s' and a.deleted_at is null) then 1 else 0 end)",
            BedAdmission::STATUS_ACTIVE
        );
    }

    /** 入住率 0~1，接口文档示例保留 3 位小数；无床位时为 0 */
    private function rate(int $occupied, int $total): float
    {
        return $total > 0 ? round($occupied / $total, 3) : 0.0;
    }
}
