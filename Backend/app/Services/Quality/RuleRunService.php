<?php

namespace App\Services\Quality;

use App\Exceptions\BusinessException;
use App\Models\QualityRule;
use App\Models\QualityRuleRun;
use App\Enums\ResponseCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * 规则执行记录查询（接口文档 06 4.3.7）。
 */
class RuleRunService
{
    /**
     * @return array<string, mixed>
     */
    public function paginate(int $ruleId, int $pageNum, int $pageSize): array
    {
        if (QualityRule::query()->find($ruleId) === null) {
            throw new BusinessException('质控规则不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        /** @var LengthAwarePaginator<QualityRuleRun> $paginator */
        $paginator = QualityRuleRun::query()
            ->where('rule_id', $ruleId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($pageSize, ['id', 'run_type', 'status', 'matched', 'metric_value', 'detail', 'operator', 'created_at'], 'page', $pageNum);

        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => collect($paginator->items())
                ->map(fn (QualityRuleRun $run) => [
                    'id' => (string) $run->id,
                    'ruleId' => (string) $run->rule_id,
                    'runType' => $run->run_type,
                    'status' => $run->status,
                    'matched' => (int) $run->matched,
                    'metricValue' => $run->metric_value,
                    'detail' => $run->detail,
                    'operator' => $run->operator,
                    'createdAt' => optional($run->created_at)->format('Y-m-d H:i:s'),
                ])
                ->all(),
        ];
    }
}
