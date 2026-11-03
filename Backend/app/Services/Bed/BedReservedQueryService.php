<?php

namespace App\Services\Bed;

use App\Models\Bed;
use App\Support\Context\RequestContext;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Support\Facades\Log;

/**
 * 预留床位查询服务（接口文档 4.3.7）。
 *
 * 只返回 RESERVED 状态的有效床位；预留人经 reserved_by 关联 sys_user.name。
 * 排序按预留截止时间升序（最先到期的排前面，走 idx_bed_bed_reserved 索引）。
 */
class BedReservedQueryService
{
    /**
     * 预留床位分页列表（4.3.7）。
     *
     * @param  array{deptId?: string, keyword?: string, orgId?: string, pageNum: int, pageSize: int}  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, mixed>}
     */
    public function reserved(array $filters): array
    {
        $keyword = LikePattern::contains($filters['keyword'] ?? null);

        $page = Bed::query()
            ->effective()
            ->where('bed_bed.bed_status', Bed::STATUS_RESERVED)
            ->when($filters['orgId'] ?? null, fn ($query, $value) => $query->where('bed_bed.org_id', $value))
            ->when($filters['deptId'] ?? null, fn ($query, $value) => $query->where('bed_bed.dept_id', $value))
            ->when($keyword, fn ($query, $pattern) => $query->where(fn ($q) => $q
                ->where('bed_bed.bed_no', 'like', $pattern)
                ->orWhere('bed_bed.room_no', 'like', $pattern)
                ->orWhere('bed_bed.reserve_reason', 'like', $pattern)))
            ->leftJoin('org_department as od', fn ($join) => $join->on('od.id', '=', 'bed_bed.dept_id')->whereNull('od.deleted_at'))
            ->leftJoin('org_organization as oo', fn ($join) => $join->on('oo.id', '=', 'bed_bed.org_id')->whereNull('oo.deleted_at'))
            ->leftJoin('sys_user as su', fn ($join) => $join->on('su.id', '=', 'bed_bed.reserved_by')->whereNull('su.deleted_at'))
            ->selectRaw(
                'bed_bed.id, bed_bed.bed_no, bed_bed.bed_status, bed_bed.dept_id, bed_bed.reserve_reason, bed_bed.reserved_until, '.
                'od.name as dept_name, oo.name as org_name, su.name as reserved_by_name'
            )
            ->orderBy('bed_bed.reserved_until')
            ->orderBy('bed_bed.id')
            ->paginate($filters['pageSize'], ['*'], 'page', $filters['pageNum']);

        Log::channel('business')->info('预留床位列表查询', [
            'trace_id' => RequestContext::traceId(),
            'filters' => $filters,
            'total' => $page->total(),
        ]);

        return PageResult::from($page);
    }
}
