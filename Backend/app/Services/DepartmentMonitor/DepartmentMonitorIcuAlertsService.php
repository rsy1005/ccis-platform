<?php

namespace App\Services\DepartmentMonitor;

use App\Http\Requests\DepartmentMonitor\DepartmentMonitorIcuAlertsRequest;
use App\Models\MonIcuAlert;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * ICU 预警筛查列表（接口文档 02 §4.2.4）。
 *
 * 以 mon_icu_alert 为主表分页，关联患者/机构/科室/在院补名；
 * 关键词匹配患者姓名、预警项目、床号；默认按 occurred_at 倒序。
 */
class DepartmentMonitorIcuAlertsService
{
    public function __construct(
        private readonly DepartmentMonitorScopeResolver $scopeResolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(DepartmentMonitorIcuAlertsRequest $request): array
    {
        $scope = $this->scopeResolver->resolve(
            $request->input('orgId'),
            $request->input('deptId'),
        );
        $pagination = $request->paginationData();

        $paginator = $this->query($request, $scope)
            ->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = array_map(
            fn (MonIcuAlert $alert) => $this->mapRow($alert),
            $paginator->items()
        );

        return $result;
    }

    /**
     * 列表查询构造：统一作用域 + 筛选 + 默认倒序。
     */
    private function query(DepartmentMonitorIcuAlertsRequest $request, DepartmentMonitorScope $scope): Builder
    {
        $query = $scope->apply(MonIcuAlert::query()->with([
            'patient:id,name,gender,age',
            'organization:id,name',
            'department:id,name',
            'admission:id,bed_no',
        ]));

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $pattern = LikePattern::contains($request->keyword());
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('alert_item', 'like', $pattern)
                    ->orWhereHas('patient', fn (Builder $p) => $p->where('name', 'like', $pattern))
                    ->orWhereHas('admission', fn (Builder $a) => $a->where('bed_no', 'like', $pattern));
            });
        }

        return $query->orderByDesc('occurred_at')->orderByDesc('id');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRow(MonIcuAlert $alert): array
    {
        return [
            'id' => (string) $alert->id,
            'patientId' => $alert->patient_id !== null ? (string) $alert->patient_id : null,
            'patientName' => $alert->patient?->name,
            'gender' => $alert->patient?->gender,
            'age' => $alert->patient?->age,
            'orgName' => $alert->organization?->name,
            'deptName' => $alert->department?->name,
            'bedNo' => $alert->admission?->bed_no,
            'alertItem' => $alert->alert_item,
            'score' => $alert->score,
            'status' => $alert->status?->value,
            'occurredAt' => $alert->occurred_at?->format('Y-m-d H:i:s'),
            'handledAt' => $alert->handled_at?->format('Y-m-d H:i:s'),
            'description' => $alert->description,
        ];
    }
}
