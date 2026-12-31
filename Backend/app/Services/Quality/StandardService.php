<?php

namespace App\Services\Quality;

use App\Exceptions\BusinessException;
use App\Models\QualityStandard;
use App\Models\User;
use App\Enums\ResponseCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * 质控标准服务（接口文档 06 §4.2）：列表 / 新增 / 编辑 / 启停 / 删除。
 *
 * 删除保护：被质控规则引用（quality_rules.standard_id）时返回 409。
 */
class StandardService
{
    private const COLUMNS = [
        'id', 'code', 'name', 'category', 'content', 'basis', 'enabled', 'sort', 'created_by_name', 'created_at',
    ];

    /**
     * 4.2.1 标准列表。
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paginate(array $filters, int $pageNum, int $pageSize): array
    {
        /** @var LengthAwarePaginator<QualityStandard> $paginator */
        $paginator = $this->baseQuery($filters)
            ->orderBy('sort')
            ->orderByDesc('id')
            ->paginate($pageSize, self::COLUMNS, 'page', $pageNum);

        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => collect($paginator->items())
                ->map(fn (QualityStandard $row) => $this->presentRow($row))
                ->all(),
        ];
    }

    /**
     * 4.2.2 新增标准。
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(array $payload, User $operator): array
    {
        if (QualityStandard::where('code', $payload['code'])->exists()) {
            throw new BusinessException("标准编码 {$payload['code']} 已存在，请更换后重试", ResponseCode::DATA_DUPLICATED);
        }

        $standard = DB::transaction(fn (): QualityStandard => QualityStandard::create([
            ...$payload,
            'enabled' => QualityStandard::ENABLED,
            'created_by' => $operator->id,
            'created_by_name' => $operator->name,
        ]));

        return $this->presentRow($standard->refresh());
    }

    /**
     * 4.2.3 编辑标准（编码可改，仍做唯一校验）。
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function update(int $id, array $payload): array
    {
        $standard = $this->findStandard($id);

        $exists = QualityStandard::where('code', $payload['code'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            throw new BusinessException("标准编码 {$payload['code']} 已存在，请更换后重试", ResponseCode::DATA_DUPLICATED);
        }

        $standard->forceFill($payload)->save();

        return $this->presentRow($standard->refresh());
    }

    /**
     * 4.2.4 启停标准（Body { enabled }）。
     *
     * @return array<string, mixed>
     */
    public function toggleEnabled(int $id, int $enabled): array
    {
        $standard = $this->findStandard($id);
        $standard->forceFill(['enabled' => $enabled])->save();

        return $this->presentRow($standard->refresh());
    }

    /**
     * 4.2.5 删除标准（被规则引用时 409）。
     */
    public function destroy(int $id): void
    {
        $standard = $this->findStandard($id);

        $referenced = DB::table('quality_rules')
            ->where('standard_id', $id)
            ->whereNull('deleted_at')
            ->exists();

        if ($referenced) {
            throw new BusinessException('该标准已被质控规则引用，无法删除', ResponseCode::DATA_REFERENCED);
        }

        $standard->delete();
    }

    private function findStandard(int $id): QualityStandard
    {
        /** @var QualityStandard|null $standard */
        $standard = QualityStandard::query()->find($id);

        if ($standard === null) {
            throw new BusinessException('质控标准不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $standard;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        $query = QualityStandard::query()->select(self::COLUMNS);

        if (isset($filters['enabled']) && $filters['enabled'] !== null && $filters['enabled'] !== '') {
            $query->where('enabled', (int) $filters['enabled']);
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        $keyword = $filters['keyword'] ?? null;

        if ($keyword !== null && $keyword !== '') {
            $like = '%'.$keyword.'%';
            $query->where(function (Builder $inner) use ($like) {
                $inner->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('content', 'like', $like);
            });
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function presentRow(QualityStandard $row): array
    {
        return [
            'id' => (string) $row->id,
            'code' => $row->code,
            'name' => $row->name,
            'category' => $row->category,
            'content' => $row->content,
            'basis' => $row->basis,
            'enabled' => (int) $row->enabled,
            'sort' => (int) $row->sort,
            'createdByName' => $row->created_by_name,
            'createdAt' => optional($row->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}
