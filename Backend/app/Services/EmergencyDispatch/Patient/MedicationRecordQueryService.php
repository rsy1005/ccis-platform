<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\EmergencyDispatch\Patient\MedicationRecordListRequest;
use App\Models\ClinMedicationRecord;
use App\Models\PatPatient;
use App\Support\PageResult;
use App\Support\Query\LikePattern;

/**
 * 用药记录列表（GET /api/v1/patients/{patientId}/medication-records，接口文档 01 §4.4.14）。
 *
 * EMR/HIS 只读镜像；时间跨度最大 90 天。
 */
class MedicationRecordQueryService
{
    /** 单次查询最大时间跨度（天） */
    private const MAX_RANGE_DAYS = 90;

    /**
     * @return array<string, mixed>
     */
    public function list(MedicationRecordListRequest $request): array
    {
        $patientId = (int) $request->route('patientId');

        if (! PatPatient::query()->where('id', $patientId)->exists()) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $startDate = $request->input('startDate');
        $endDate = $request->input('endDate');
        $this->assertRange($startDate, $endDate);

        $keyword = $request->keyword();
        $pattern = $keyword !== null ? LikePattern::contains($keyword) : null;

        $page = $request->paginationData();

        $paginator = ClinMedicationRecord::query()
            ->where('patient_id', $patientId)
            ->when($startDate !== null, fn ($q) => $q->where('executed_at', '>=', $startDate.' 00:00:00'))
            ->when($endDate !== null, fn ($q) => $q->where('executed_at', '<=', $endDate.' 23:59:59'))
            ->when($pattern !== null, fn ($q) => $q->where(fn ($w) => $w
                ->where('drug_name', 'like', $pattern)
                ->orWhere('drug_code', 'like', $pattern)))
            ->when($request->input('route') !== null, fn ($q) => $q->where('route', $request->input('route')))
            ->when($request->input('execStatus') !== null, fn ($q) => $q->where('exec_status', $request->input('execStatus')))
            ->orderByDesc('executed_at')
            ->paginate($page['pageSize'], ['*'], 'pageNum', $page['pageNum']);

        $list = $paginator->getCollection()->map(fn (ClinMedicationRecord $record) => [
            'id' => (string) $record->id,
            'recordNo' => $record->record_no,
            'patientId' => (string) $record->patient_id,
            'eventId' => $record->event_id === null ? null : (string) $record->event_id,
            'drugCode' => $record->drug_code,
            'drugName' => $record->drug_name,
            'dosage' => $record->dosage,
            'unit' => $record->unit,
            'route' => $record->route,
            'frequency' => $record->frequency,
            'executedAt' => $record->executed_at?->format('Y-m-d H:i:s'),
            'executorName' => $record->executor_name,
            'execStatus' => $record->exec_status,
            'sourceSystem' => $record->source_system,
            'syncedAt' => $record->synced_at?->format('Y-m-d H:i:s'),
        ]);

        $paginator->setCollection($list);

        return PageResult::from($paginator);
    }

    private function assertRange(?string $startDate, ?string $endDate): void
    {
        if ($startDate === null || $endDate === null) {
            return;
        }

        $days = (strtotime($endDate) - strtotime($startDate)) / 86400;

        if ($days > self::MAX_RANGE_DAYS) {
            throw new BusinessException('查询时间范围不能超过 90 天', ResponseCode::BUSINESS_ERROR);
        }
    }
}
