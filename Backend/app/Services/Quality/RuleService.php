<?php

namespace App\Services\Quality;

use App\Exceptions\BusinessException;
use App\Models\QualityRule;
use App\Models\User;
use App\Enums\ResponseCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * 质控规则服务：列表 / 新增 / 编辑 / 启停（接口文档 06 4.3.1~4.3.4）。
 *
 * 试跑与执行见 RuleEngineService，执行记录见 RuleRunService。
 */
class RuleService
{
    public function __construct(
        private readonly RuleConditionValidator $validator,
        private readonly RuleMetricRegistry $registry,
    ) {}

    /**
     * 4.3.1 规则列表。
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paginate(array $filters, int $pageNum, int $pageSize): array
    {
        /** @var LengthAwarePaginator<QualityRule> $paginator */
        $paginator = $this->baseQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($pageSize, ['id', 'name', 'standard_id', 'severity', 'condition_json', 'remark', 'enabled', 'created_by_name', 'created_at'], 'page', $pageNum);

        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => collect($paginator->items())
                ->map(fn (QualityRule $row) => $this->presentRow($row))
                ->all(),
        ];
    }

    /**
     * 4.3.2 新增规则。
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(array $payload, User $operator): array
    {
        $payload['condition_json'] = $this->validator->validate($payload['condition_json'] ?? null);

        $rule = QualityRule::create([
            ...$payload,
            'enabled' => 1,
            'created_by' => $operator->id,
            'created_by_name' => $operator->name,
        ]);

        return $this->presentRow($rule->refresh());
    }

    /**
     * 4.3.3 编辑规则。
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function update(int $id, array $payload): array
    {
        $rule = $this->findRule($id);
        $payload['condition_json'] = $this->validator->validate($payload['condition_json'] ?? null);
        $rule->forceFill($payload)->save();

        return $this->presentRow($rule->refresh());
    }

    /**
     * 4.3.4 启停规则（Body { enabled }）。
     *
     * @return array<string, mixed>
     */
    public function toggleEnabled(int $id, int $enabled): array
    {
        $rule = $this->findRule($id);
        $rule->forceFill(['enabled' => $enabled])->save();

        return $this->presentRow($rule->refresh());
    }

    /**
     * 指标目录（前端条件构造器数据源）。
     *
     * @return array<int, array<string, mixed>>
     */
    public function metricCatalog(): array
    {
        return collect($this->registry->all())
            ->map(fn (array $meta, string $metric) => [
                'metric' => $metric,
                'label' => $meta['label'],
                'unit' => $meta['unit'],
            ])
            ->values()
            ->all();
    }

    private function findRule(int $id): QualityRule
    {
        /** @var QualityRule|null $rule */
        $rule = QualityRule::query()->find($id);

        if ($rule === null) {
            throw new BusinessException('质控规则不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $rule;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        $query = QualityRule::query();

        if (isset($filters['enabled']) && $filters['enabled'] !== null && $filters['enabled'] !== '') {
            $query->where('enabled', (int) $filters['enabled']);
        }

        if (! empty($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }

        $keyword = $filters['keyword'] ?? null;

        if ($keyword !== null && $keyword !== '') {
            $query->where('name', 'like', '%'.$keyword.'%');
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function presentRow(QualityRule $row): array
    {
        $condition = $row->condition_json ?? [];

        return [
            'id' => (string) $row->id,
            'name' => $row->name,
            'standardId' => $row->standard_id === null ? null : (string) $row->standard_id,
            'severity' => $row->severity,
            'condition' => [
                'metric' => $condition['metric'] ?? null,
                'metricLabel' => isset($condition['metric']) ? $this->registry->label((string) $condition['metric']) : null,
                'operator' => $condition['operator'] ?? null,
                'value' => isset($condition['value']) ? (float) $condition['value'] : null,
            ],
            'remark' => $row->remark,
            'enabled' => (int) $row->enabled,
            'createdByName' => $row->created_by_name,
            'createdAt' => optional($row->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}
