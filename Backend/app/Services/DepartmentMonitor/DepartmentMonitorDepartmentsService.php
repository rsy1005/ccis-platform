<?php

namespace App\Services\DepartmentMonitor;

use App\Enums\WarningStatus;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorDepartmentsRequest;
use App\Models\Bed;
use App\Models\BedAdmission;
use App\Models\OrgDepartment;
use App\Models\WrnWarning;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * 科室运行概况（接口文档 02 §4.2.3）。
 *
 * 分页返回科室列表的床位与预警聚合：总床 / 在床 / 预警数 / 在床率。
 *
 * 落地口径（已与 §3.3 依赖分析对齐）：
 * - 科室清单以本地 org_department（status='ENABLED'）为准，API-02 serviceScopes 接入后切换；
 * - totalBeds = bed_bed 中 is_effective=1 的床位（复用 scopeEffective）；
 * - occupiedBeds = bed_admission 中 status='ACTIVE' 的记录数（唯一索引保证每床至多一条，同 §3.1 在床口径）；
 * - warningCount = wrn_warning 未闭环预警数（PENDING + PROCESSING）；
 * - occupancyRate = occupiedBeds / totalBeds，分母 0 → 0，保留 4 位小数。
 */
class DepartmentMonitorDepartmentsService
{
    public function __construct(
        private readonly DepartmentMonitorScopeResolver $scopeResolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(DepartmentMonitorDepartmentsRequest $request): array
    {
        $scope = $this->scopeResolver->resolve($request->input('orgId'), null);
        $pagination = $request->paginationData();

        $paginator = $this->departmentQuery($request, $scope)
            ->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = $this->buildList(collect($paginator->items()));

        return $result;
    }

    /**
     * 科室查询：统一作用域（启用、未软删、机构存在）+ 关键字（名称/编码）。
     */
    private function departmentQuery(DepartmentMonitorDepartmentsRequest $request, DepartmentMonitorScope $scope): Builder
    {
        $query = $scope->departmentQuery();

        $pattern = LikePattern::contains($request->keyword());
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('name', 'like', $pattern)->orWhere('code', 'like', $pattern);
            });
        }

        return $query->orderBy('sort_no')->orderBy('name')->orderBy('id');
    }

    /**
     * @param  Collection<int, OrgDepartment>  $departments
     * @return array<int, array<string, mixed>>
     */
    private function buildList(Collection $departments): array
    {
        if ($departments->isEmpty()) {
            return [];
        }

        $deptIds = $departments->pluck('id')->all();

        $totalBeds = $this->countByDept(
            Bed::query()->effective()->whereIn('dept_id', $deptIds)
        );
        $occupiedBeds = $this->countByDept(
            BedAdmission::query()->where('status', BedAdmission::STATUS_ACTIVE)->whereIn('dept_id', $deptIds)
        );
        $warningCount = $this->countByDept(
            WrnWarning::query()
                ->whereIn('status', [WarningStatus::PENDING->value, WarningStatus::PROCESSING->value])
                ->whereIn('dept_id', $deptIds)
        );

        return $departments->map(function (OrgDepartment $dept) use ($totalBeds, $occupiedBeds, $warningCount): array {
            $beds = (int) $totalBeds->get((string) $dept->id, 0);
            $occupied = (int) $occupiedBeds->get((string) $dept->id, 0);

            return [
                'deptId' => (string) $dept->id,
                'deptName' => $dept->name,
                'totalBeds' => $beds,
                'occupiedBeds' => $occupied,
                'warningCount' => (int) $warningCount->get((string) $dept->id, 0),
                'occupancyRate' => $beds > 0 ? round($occupied / $beds, 4) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * 按 dept_id 聚合计数，键统一为字符串。
     *
     * @return Collection<string, int>
     */
    private function countByDept(Builder $query): Collection
    {
        return $query
            ->selectRaw('dept_id, COUNT(*) AS cnt')
            ->groupBy('dept_id')
            ->get()
            ->mapWithKeys(fn ($row): array => [
                (string) $row->getAttribute('dept_id') => (int) $row->getAttribute('cnt'),
            ]);
    }
}
