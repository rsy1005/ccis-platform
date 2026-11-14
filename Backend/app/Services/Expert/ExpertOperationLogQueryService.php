<?php

namespace App\Services\Expert;

use App\Models\ExpertOperationLog;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * 专家操作日志查询（GET /api/v1/experts/operation-logs）。
 */
class ExpertOperationLogQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function list(?string $keyword, int $pageNum, int $pageSize): array
    {
        $query = ExpertOperationLog::query();

        // keyword：专家姓名 / 操作类型 / 详情 三字段 OR LIKE
        $pattern = LikePattern::contains($keyword);

        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern) {
                $q->where('expert_name', 'like', $pattern)
                    ->orWhere('action', 'like', $pattern)
                    ->orWhere('detail', 'like', $pattern);
            });
        }

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($pageSize, ['*'], 'pageNum', $pageNum);

        $list = $paginator->getCollection()
            ->map(fn (ExpertOperationLog $log) => [
                'id' => (string) $log->id,
                'expertId' => (string) $log->expert_id,
                'expertName' => $log->expert_name,
                'action' => $log->action,
                'detail' => $log->detail,
                'operator' => $log->operator,
                'createdAt' => $log->created_at?->format('Y-m-d H:i:s'),
            ])
            ->all();

        return PageResult::from($paginator, $list);
    }
}
