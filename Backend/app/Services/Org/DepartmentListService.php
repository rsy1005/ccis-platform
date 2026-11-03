<?php

namespace App\Services\Org;

use App\Models\OrgDepartment;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * 科室列表（GET /api/v1/departments，接口文档 06 §4.13.1 / 03 §4.5.1）。
 */
class DepartmentListService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function list(array $filters, int $pageNum, int $pageSize): array
    {
        $query = OrgDepartment::query()->with(['org:id,name', 'chief:id,name']);

        if (! empty($filters['keyword'])) {
            $keyword = LikePattern::contains($filters['keyword']);
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('name', 'like', $keyword)
                    ->orWhere('code', 'like', $keyword);
            });
        }

        if (! empty($filters['orgId'])) {
            $query->where('org_id', $filters['orgId']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->orderBy('sort_no')
            ->orderBy('id')
            ->paginate($pageSize, ['*'], 'pageNum', $pageNum);

        $result = PageResult::from($paginator);
        $result['list'] = array_map(
            fn (OrgDepartment $dept): array => $this->format($dept),
            $paginator->items()
        );

        return $result;
    }

    /**
     * 列表项（管理页表格）：不含 description / version。
     *
     * @return array<string, mixed>
     */
    public function format(OrgDepartment $dept): array
    {
        return [
            'id' => (string) $dept->id,
            'orgId' => (string) $dept->org_id,
            'orgName' => $dept->org?->name,
            'name' => $dept->name,
            'code' => $dept->code,
            'type' => $dept->type,
            'chiefId' => $dept->chief_id ? (string) $dept->chief_id : null,
            'chiefName' => $dept->chief?->name,
            'isPublic' => (bool) $dept->is_public,
            'isWorkUnit' => (bool) $dept->is_work_unit,
            'memberCount' => (int) $dept->member_count,
            'sortNo' => (int) $dept->sort_no,
            'status' => $dept->status,
            'createdAt' => $dept->created_at?->format('Y-m-d H:i:s'),
            'updatedAt' => $dept->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
