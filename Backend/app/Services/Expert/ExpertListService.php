<?php

namespace App\Services\Expert;

use App\Models\SysExpert;
use App\Services\Expert\Support\ExpertPresenter;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * 专家列表（GET /api/v1/experts）。
 */
class ExpertListService
{
    public function __construct(private readonly ExpertPresenter $presenter) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function list(array $filters, int $pageNum, int $pageSize): array
    {
        $query = SysExpert::query()->with('account:id,login_name,status,created_at');

        // keyword：姓名 / 手机号 / 擅长方向 三字段 OR LIKE
        if (! empty($filters['keyword'])) {
            $keyword = LikePattern::contains($filters['keyword']);
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('name', 'like', $keyword)
                    ->orWhere('phone', 'like', $keyword)
                    ->orWhere('specialty', 'like', $keyword);
            });
        }

        if (! empty($filters['dept'])) {
            $query->where('dept', 'like', LikePattern::contains($filters['dept']));
        }

        if (! empty($filters['title'])) {
            $query->where('title', $filters['title']);
        }

        // status：0 也要能筛，故不能用 empty 判断
        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', (int) $filters['status']);
        }

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($pageSize, ['*'], 'pageNum', $pageNum);

        $list = $paginator->getCollection()
            ->map(fn (SysExpert $expert) => $this->presenter->format($expert))
            ->all();

        return PageResult::from($paginator, $list);
    }
}
