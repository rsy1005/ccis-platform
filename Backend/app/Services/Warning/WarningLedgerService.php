<?php

namespace App\Services\Warning;

use App\Http\Requests\Warning\WarningLedgerRequest;
use App\Models\WrnWarning;
use App\Services\Warning\Concerns\MapsWarningRow;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * 预警处置台账（接口文档 02 §4.1.2）。
 *
 * 分页查询 + 筛选 + 白名单排序；关联患者/机构/科室只取展示字段，不返回档案正文。
 */
class WarningLedgerService
{
    use MapsWarningRow;

    /**
     * 排序白名单：别名 => 列名。
     */
    private const SORTABLE = [
        'triggeredAt' => 'triggered_at',
        'handledAt' => 'handled_at',
        'updatedAt' => 'updated_at',
    ];

    /**
     * @return array{pageNum: int, pageSize: int, total: int, list: array}
     */
    public function handle(WarningLedgerRequest $request): array
    {
        $query = WrnWarning::query()
            ->select([
                'id', 'warning_no', 'severity', 'category', 'warning_name',
                'patient_id', 'org_id', 'dept_id', 'bed_no', 'trigger_metric',
                'status', 'handler_name',
                'triggered_at', 'handled_at', 'version', 'updated_at',
            ])
            ->with([
                'patient:id,name,gender,age',
                'organization:id,name',
                'department:id,name',
            ]);

        $this->applyFilters($query, $request);

        $sort = $request->sort(self::SORTABLE, 'triggered_at');
        $query->orderBy($sort['column'], $sort['direction'])->orderBy('id');

        $pagination = $request->paginationData();
        $paginator = $query->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = array_map(
            fn (WrnWarning $warning) => $this->mapLedgerRow($warning),
            $paginator->items()
        );

        return $result;
    }

    /**
     * 组装筛选条件。
     */
    private function applyFilters(Builder $query, WarningLedgerRequest $request): void
    {
        foreach ([
            'status' => 'status',
            'severity' => 'severity',
            'category' => 'category',
            'orgId' => 'org_id',
            'deptId' => 'dept_id',
            'handlerId' => 'handler_id',
        ] as $param => $column) {
            $value = $request->input($param);
            if ($value !== null && $value !== '') {
                $query->where($column, $value);
            }
        }

        $startDate = $request->input('startDate');
        if (is_string($startDate) && $startDate !== '') {
            $query->where('triggered_at', '>=', Carbon::parse($startDate)->startOfDay());
        }

        $endDate = $request->input('endDate');
        if (is_string($endDate) && $endDate !== '') {
            $query->where('triggered_at', '<=', Carbon::parse($endDate)->endOfDay());
        }

        $pattern = LikePattern::contains($request->keyword());
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('warning_no', 'like', $pattern)
                    ->orWhere('warning_name', 'like', $pattern)
                    ->orWhere('trigger_metric', 'like', $pattern)
                    ->orWhereHas('patient', fn (Builder $patient) => $patient->where('name', 'like', $pattern));
            });
        }
    }
}
