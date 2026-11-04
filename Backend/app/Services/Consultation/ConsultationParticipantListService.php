<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstParticipant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * 会诊参与人列表（接口文档 4.3.10）。
 *
 * 分页读 cst_participant，软删行默认不出现；会诊室写入的 EXTERNAL 行
 * 与主系统补录的 LOCAL 行同样展示，按角色、主键稳定排序。
 */
class ConsultationParticipantListService
{
    private const COLUMNS = [
        'id', 'consultation_id', 'user_id', 'role', 'role_name', 'name',
        'org_name', 'join_at', 'leave_at', 'source', 'online', 'phone', 'created_at',
    ];

    public function __construct(
        private readonly ConsultationParticipantPresenter $presenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function paginate(int $consultationId, int $pageNum, int $pageSize): array
    {
        $this->assertConsultationExists($consultationId);

        /** @var LengthAwarePaginator<CstParticipant> $paginator */
        $paginator = CstParticipant::query()
            ->where('consultation_id', $consultationId)
            ->orderBy('role')
            ->orderBy('id')
            ->paginate($pageSize, self::COLUMNS, 'page', $pageNum);

        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => array_map(
                fn (CstParticipant $row) => $this->presenter->present($row),
                $paginator->items()
            ),
        ];
    }

    private function assertConsultationExists(int $consultationId): void
    {
        if (! CstConsultation::query()->whereKey($consultationId)->exists()) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }
    }
}
