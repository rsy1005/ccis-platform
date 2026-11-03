<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstOpinion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * 会诊过程意见列表（接口文档 4.3.12）。
 *
 * 按记录时间正序分页；只返回意见本身，不内嵌素材列表。
 */
class ConsultationOpinionListService
{
    private const COLUMNS = [
        'id', 'consultation_id', 'content', 'voice_url',
        'recorder_id', 'recorder_name', 'recorded_at',
    ];

    public function __construct(
        private readonly ConsultationOpinionPresenter $presenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function paginate(int $consultationId, int $pageNum, int $pageSize): array
    {
        if (! CstConsultation::query()->whereKey($consultationId)->exists()) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        /** @var LengthAwarePaginator<CstOpinion> $paginator */
        $paginator = CstOpinion::query()
            ->where('consultation_id', $consultationId)
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->paginate($pageSize, self::COLUMNS, 'page', $pageNum);

        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => array_map(
                fn (CstOpinion $row) => $this->presenter->present($row),
                $paginator->items()
            ),
        ];
    }
}
