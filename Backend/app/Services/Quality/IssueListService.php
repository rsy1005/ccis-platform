<?php

namespace App\Services\Quality;

use App\Models\QualityIssue;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * 质控问题列表查询（接口文档 06 4.1.1）。
 */
class IssueListService
{
    private const COLUMNS = [
        'id', 'issue_no', 'title', 'description', 'dept', 'source', 'status',
        'handler', 'deadline', 'created_by_name', 'created_at',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paginate(array $filters, int $pageNum, int $pageSize): array
    {
        /** @var LengthAwarePaginator<QualityIssue> $paginator */
        $paginator = $this->baseQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($pageSize, self::COLUMNS, 'page', $pageNum);

        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => collect($paginator->items())
                ->map(fn (QualityIssue $row) => $this->presentRow($row))
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        $query = QualityIssue::query()->select(self::COLUMNS);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['dept'])) {
            $query->where('dept', 'like', '%'.$filters['dept'].'%');
        }

        $keyword = $filters['keyword'] ?? null;

        if ($keyword !== null && $keyword !== '') {
            $like = '%'.$keyword.'%';
            $query->where(function (Builder $inner) use ($like) {
                $inner->where('title', 'like', $like)
                    ->orWhere('issue_no', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function presentRow(QualityIssue $row): array
    {
        return [
            'id' => (string) $row->id,
            'issueNo' => $row->issue_no,
            'title' => $row->title,
            'description' => $row->description,
            'dept' => $row->dept,
            'source' => $row->source,
            'status' => $row->status,
            'handler' => $row->handler,
            'deadline' => $row->deadline?->format('Y-m-d'),
            'createdByName' => $row->created_by_name,
            'createdAt' => optional($row->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}
