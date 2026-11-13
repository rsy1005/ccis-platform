<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\EmergencyDispatch\Patient\ClinicalRecordListRequest;
use App\Models\ClinRecord;
use App\Models\PatPatient;
use App\Support\PageResult;

/**
 * 病历子记录查询（GET /api/v1/patients/{patientId}/clinical-records，接口文档 01 §4.4.13）。
 *
 * 患者档案各标签下的病历子记录（检验检查、护理、用药、处置、置管、辅助等），
 * EMR/HIS 只读，记录级明示 readOnly。
 */
class ClinicalRecordQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function list(ClinicalRecordListRequest $request): array
    {
        $patientId = (int) $request->route('patientId');

        /** @var PatPatient|null $patient */
        $patient = PatPatient::query()->find($patientId);

        if ($patient === null) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $page = $request->paginationData();

        $paginator = ClinRecord::query()
            ->where('patient_id', $patientId)
            ->when($request->input('recordType') !== null, fn ($q) => $q->where('record_type', $request->input('recordType')))
            ->when($request->input('reviewStatus') !== null, fn ($q) => $q->where('review_status', $request->input('reviewStatus')))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($page['pageSize'], ['*'], 'pageNum', $page['pageNum']);

        $list = $paginator->getCollection()->map(fn (ClinRecord $record) => [
            'id' => (string) $record->id,
            'recordNo' => $record->record_no,
            'scope' => $record->scope,
            'recordType' => $record->record_type,
            'patientId' => (string) $record->patient_id,
            'patientName' => $patient->name,
            'eventId' => $record->event_id === null ? null : (string) $record->event_id,
            'occurredAt' => $record->occurred_at?->format('Y-m-d H:i:s'),
            'content' => $record->content,
            'operatorName' => $record->operator_name,
            'reviewStatus' => $record->review_status,
            'sourceSystem' => $record->source_system,
            'syncedAt' => $record->synced_at?->format('Y-m-d H:i:s'),
            'readOnly' => (bool) $record->read_only,
        ]);

        $paginator->setCollection($list);

        return PageResult::from($paginator);
    }
}
