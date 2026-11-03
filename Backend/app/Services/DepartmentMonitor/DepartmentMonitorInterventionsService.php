<?php

namespace App\Services\DepartmentMonitor;

use App\Http\Requests\DepartmentMonitor\DepartmentMonitorInterventionsRequest;
use App\Models\MonIntervention;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * 待预测与干预记录（接口文档 02 §4.2.5）。
 *
 * 以 mon_intervention 为主表分页，关联患者/机构/科室补名；
 * 关键词匹配患者姓名、预测结论、干预措施；默认按 predicted_at 倒序。
 */
class DepartmentMonitorInterventionsService
{
    /**
     * @return array<string, mixed>
     */
    public function handle(DepartmentMonitorInterventionsRequest $request): array
    {
        $pagination = $request->paginationData();

        $paginator = $this->query($request)
            ->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = array_map(
            fn (MonIntervention $intervention) => $this->mapRow($intervention),
            $paginator->items()
        );

        return $result;
    }

    /**
     * 列表查询构造：最小关联 + 筛选 + 默认倒序。
     */
    private function query(DepartmentMonitorInterventionsRequest $request): Builder
    {
        $query = MonIntervention::query()->with([
            'patient:id,name,gender,age',
            'organization:id,name',
            'department:id,name',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $pattern = LikePattern::contains($request->keyword());
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('prediction', 'like', $pattern)
                    ->orWhere('measure', 'like', $pattern)
                    ->orWhereHas('patient', fn (Builder $p) => $p->where('name', 'like', $pattern));
            });
        }

        return $query->orderByDesc('predicted_at')->orderByDesc('id');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRow(MonIntervention $intervention): array
    {
        return [
            'id' => (string) $intervention->id,
            'patientId' => $intervention->patient_id !== null ? (string) $intervention->patient_id : null,
            'patientName' => $intervention->patient?->name,
            'gender' => $intervention->patient?->gender,
            'age' => $intervention->patient?->age,
            'orgName' => $intervention->organization?->name,
            'deptName' => $intervention->department?->name,
            'prediction' => $intervention->prediction,
            'measure' => $intervention->measure,
            'status' => $intervention->status?->value,
            'predictedAt' => $intervention->predicted_at?->format('Y-m-d H:i:s'),
            'reviewedAt' => $intervention->reviewed_at?->format('Y-m-d H:i:s'),
            'archivedAt' => $intervention->archived_at?->format('Y-m-d H:i:s'),
        ];
    }
}