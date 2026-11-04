<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;
use Illuminate\Support\Facades\DB;

/**
 * 会诊转交记录查询（接口文档 4.3.24）。
 *
 * 只读，不分页：单会诊转交次数有限，超过 50 条按最近的 50 条返回并置 truncated。
 * 倒序按 created_at DESC，同秒按 id DESC。
 */
class ConsultationHandoverListService
{
    /**
     * 返回条数上限。
     */
    private const LIMIT = 50;

    public function __construct(
        private readonly HandoverPresenter $presenter,
        private readonly ConsultationNameLookup $names,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function list(int $consultationId): array
    {
        $exists = CstConsultation::query()->where('id', $consultationId)->exists();

        if (! $exists) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $total = (int) CstConsultationHandover::query()
            ->where('consultation_id', $consultationId)
            ->count();

        $rows = CstConsultationHandover::query()
            ->where('consultation_id', $consultationId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get();

        return [
            'total' => $total,
            'truncated' => $total > self::LIMIT,
            'list' => $this->presentRows($rows),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, CstConsultationHandover>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function presentRows($rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $userIds = $rows->flatMap(fn (CstConsultationHandover $row) => [
            $row->from_doctor_id,
            $row->to_doctor_id,
            $row->created_by,
        ])->all();

        $queueIds = $rows->pluck('to_queue_id')->all();

        $users = $this->names->users($userIds);
        $queueNames = $this->names->queues($queueIds);

        return $rows
            ->map(fn (CstConsultationHandover $row) => $this->presenter->present($row, $users, $queueNames))
            ->all();
    }
}
