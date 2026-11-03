<?php

namespace App\Services\Bed;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Support\Context\RequestContext;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Support\Facades\Log;

/**
 * 床位列表查询服务（接口文档 4.3.4）。
 *
 * 列表口径：只显示床位状态与该床病人。
 * 文档约定"预留/清洁/维护归入其他、列表默认不显示"——因此未传
 * bedStatus 时默认只返回 AVAILABLE / OCCUPIED（这两种状态可传参筛选）。
 * 占用侧患者信息来自在院记录（ACTIVE）及其患者主数据，联查用 leftJoin：
 * 数据异常缺患者时床位行不丢，患者字段为 null。
 */
class BedListQueryService
{
    /**
     * 床位分页列表（4.3.4）。
     *
     * @param  array{bedNo?: string, bedStatus?: string, bedType?: string, deptId?: string, hospitalId?: string, keyword?: string, pageNum: int, pageSize: int}  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, mixed>}
     */
    public function list(array $filters): array
    {
        $page = $this->listQuery($filters)
            ->paginate($filters['pageSize'], ['*'], 'page', $filters['pageNum']);

        Log::channel('business')->info('床位列表查询', [
            'trace_id' => RequestContext::traceId(),
            'filters' => $filters,
            'total' => $page->total(),
        ]);

        return PageResult::from($page);
    }

    /**
     * 列表查询构造（select 为最小字段集，别名与接口文档字段一一对应，
     * 序列化时由 ApiSerializes 统一转 camelCase / 字符串 ID / 时间格式）。
     *
     * @param  array<string, mixed>  $filters
     */
    private function listQuery(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $keyword = LikePattern::contains($filters['keyword'] ?? null);
        $bedNo = LikePattern::contains($filters['bedNo'] ?? null);

        return Bed::query()
            ->effective()
            // 默认不显示预留/清洁/维护床位（文档：归入"其他"、默认不显示）
            ->when(
                $filters['bedStatus'] ?? null,
                fn ($query, $value) => $query->where('bed_bed.bed_status', $value),
                fn ($query) => $query->whereIn('bed_bed.bed_status', [Bed::STATUS_AVAILABLE, Bed::STATUS_OCCUPIED])
            )
            ->when($filters['bedType'] ?? null, fn ($query, $value) => $query->where('bed_bed.bed_type', $value))
            ->when($filters['deptId'] ?? null, fn ($query, $value) => $query->where('bed_bed.dept_id', $value))
            ->when($filters['hospitalId'] ?? null, fn ($query, $value) => $query->where('bed_bed.org_id', $value))
            ->when($bedNo, fn ($query, $pattern) => $query->where('bed_bed.bed_no', 'like', $pattern))
            ->when($keyword, fn ($query, $pattern) => $query->where(fn ($q) => $q
                ->where('bed_bed.bed_no', 'like', $pattern)
                ->orWhere('bed_bed.room_no', 'like', $pattern)
                ->orWhere('pp.name', 'like', $pattern)
                ->orWhere('ba.diagnosis', 'like', $pattern)))
            ->leftJoin('bed_admission as ba', fn ($join) => $join
                ->on('ba.bed_id', '=', 'bed_bed.id')
                ->where('ba.status', BedAdmission::STATUS_ACTIVE)
                ->whereNull('ba.deleted_at'))
            ->leftJoin('pat_patient as pp', fn ($join) => $join->on('pp.id', '=', 'ba.patient_id')->whereNull('pp.deleted_at'))
            ->leftJoin('org_department as od', fn ($join) => $join->on('od.id', '=', 'bed_bed.dept_id')->whereNull('od.deleted_at'))
            ->leftJoin('org_organization as oo', fn ($join) => $join->on('oo.id', '=', 'bed_bed.org_id')->whereNull('oo.deleted_at'))
            ->selectRaw(sprintf(
                'bed_bed.id, bed_bed.bed_no, bed_bed.bed_status, bed_bed.bed_type, bed_bed.dept_id, bed_bed.updated_at, '.
                'od.name as dept_name, oo.id as hospital_id, oo.name as hospital_name, pp.id as patient_id, pp.name as patient_name, '.
                'pp.gender, pp.age, ba.diagnosis, ba.severity, '.
                "exists (select 1 from dev_device dv where dv.bed_id = bed_bed.id and dv.device_type = 'CAMERA' and dv.deleted_at is null) as camera_online"
            ))
            ->orderBy('bed_bed.sort_no')
            ->orderBy('bed_bed.id');
    }
}
