<?php

namespace App\Services\FiveCenters;

use App\Models\CtrReceiveConsultation;
use App\Support\Context\RequestContext;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 中心接收会诊列表（接口文档 02 §4.5.3）。
 *
 * 120 车 / 下级机构发起的接收会诊，患者与发起人信息已冗余于本表；
 * 日期范围落在 created_at（startDate 00:00:00 ~ endDate 23:59:59 闭区间）。
 */
class FiveCentersReceiveConsultationListService
{
    public function __construct(
        private readonly CenterResolver $resolver,
    ) {}

    /**
     * @param  array{code: string, status?: string, source?: string, keyword?: string, startDate?: string, endDate?: string, pageNum: int, pageSize: int}  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, array<string, mixed>>}
     */
    public function list(array $filters): array
    {
        $center = $this->resolver->resolve($filters['code']);

        $page = $this->baseQuery($filters, (int) $center->id)
            ->paginate(perPage: $filters['pageSize'], page: $filters['pageNum'])
            ->through(fn ($row) => $this->formatRow($row));

        Log::channel('business')->info('五大中心接收会诊列表查询', [
            'trace_id' => RequestContext::traceId(),
            'code' => $filters['code'],
            'total' => $page->total(),
        ]);

        return PageResult::from($page);
    }

    private function baseQuery(array $filters, int $centerId): Builder
    {
        $keyword = LikePattern::contains($filters['keyword'] ?? null);

        return CtrReceiveConsultation::query()
            ->where('center_id', $centerId)
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['source'] ?? null, fn ($query, $value) => $query->where('source', $value))
            ->when($keyword, fn ($query, $pattern) => $query->where(fn ($q) => $q
                ->where('consult_no', 'like', $pattern)
                ->orWhere('patient_name', 'like', $pattern)
                ->orWhere('chief_complaint', 'like', $pattern)
                ->orWhere('source_name', 'like', $pattern)
                ->orWhere('initiator_name', 'like', $pattern)))
            ->when($filters['startDate'] ?? null, fn ($query, $value) => $query->where('created_at', '>=', Carbon::parse($value)->startOfDay()))
            ->when($filters['endDate'] ?? null, fn ($query, $value) => $query->where('created_at', '<=', Carbon::parse($value)->endOfDay()))
            ->select([
                'id', 'consult_no', 'source', 'source_name', 'patient_name', 'gender', 'age',
                'chief_complaint', 'initiator_name', 'created_at', 'status', 'handler_name',
                'handled_at', 'note', 'version',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRow(CtrReceiveConsultation $row): array
    {
        return [
            'id' => (string) $row->id,
            'consultNo' => $row->consult_no,
            'source' => $row->source,
            'sourceName' => $row->source_name,
            'patientName' => $row->patient_name,
            'gender' => $row->gender,
            'age' => $row->age !== null ? (int) $row->age : null,
            'chiefComplaint' => $row->chief_complaint,
            'initiatorName' => $row->initiator_name,
            'createdAt' => $row->created_at?->format('Y-m-d H:i:s'),
            'status' => $row->status,
            'handlerName' => $row->handler_name,
            'handledAt' => $row->handled_at?->format('Y-m-d H:i:s'),
            'note' => $row->note,
            'version' => $row->version,
        ];
    }
}