<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\EmergencyDispatch\Patient\PrehospitalRecordIdRequest;
use App\Http\Requests\EmergencyDispatch\Patient\PrehospitalRecordListRequest;
use App\Models\ClinNewsScore;
use App\Models\ClinRecord;
use App\Models\ClinRecordFourGroup;
use App\Models\ClinVital;
use App\Models\PatPatient;
use App\Support\PageResult;

/**
 * 院前病历查询（GET /api/v1/prehospital-records，接口文档 01 §4.4.6/4.4.7）。
 *
 * 病历为只读：EMR/HIS 归档数据经数据网关落 clin_record，
 * 本系统不提供病历修改入口；详情附带四组多选、最新体征与 NEWS。
 */
class PrehospitalRecordQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function list(PrehospitalRecordListRequest $request): array
    {
        $page = $request->paginationData();

        $paginator = ClinRecord::query()
            ->where('scope', 'PREHOSPITAL')
            ->when($request->input('patientId') !== null, fn ($q) => $q->where('patient_id', $request->input('patientId')))
            ->when($request->input('eventId') !== null, fn ($q) => $q->where('event_id', $request->input('eventId')))
            ->when($request->input('formProgress') !== null, fn ($q) => $q->where('form_progress', $request->input('formProgress')))
            ->when($request->input('submitStatus') !== null, fn ($q) => $q->where('submit_status', $request->input('submitStatus')))
            ->when($request->input('patientType') !== null, function ($q) use ($request) {
                $q->whereIn('patient_id', PatPatient::query()
                    ->select('id')
                    ->where('patient_type', $request->input('patientType')));
            })
            ->orderByDesc('id')
            ->paginate($page['pageSize'], ['*'], 'pageNum', $page['pageNum']);

        $patients = PatPatient::query()
            ->whereIn('id', $paginator->getCollection()->pluck('patient_id'))
            ->get()
            ->keyBy('id');

        $list = $paginator->getCollection()->map(function (ClinRecord $record) use ($patients) {
            /** @var PatPatient|null $patient */
            $patient = $patients->get($record->patient_id);

            return [
                'id' => (string) $record->id,
                'recordNo' => $record->record_no,
                'scope' => $record->scope,
                'recordType' => $record->record_type,
                'patientId' => (string) $record->patient_id,
                'patientName' => $patient?->name,
                'patientType' => $patient?->patient_type,
                'eventId' => $record->event_id === null ? null : (string) $record->event_id,
                'formProgress' => $record->form_progress,
                'submitStatus' => $record->submit_status,
                'occurredAt' => $record->occurred_at?->format('Y-m-d H:i:s'),
                'diagnosis' => $record->diagnosis,
                'sourceSystem' => $record->source_system,
                'syncedAt' => $record->synced_at?->format('Y-m-d H:i:s'),
                'readOnly' => (bool) $record->read_only,
            ];
        });

        $paginator->setCollection($list);

        return PageResult::from($paginator);
    }

    /**
     * @return array<string, mixed>
     */
    public function show(PrehospitalRecordIdRequest $request): array
    {
        /** @var ClinRecord|null $record */
        $record = ClinRecord::query()->find($request->route('id'));

        if ($record === null) {
            throw new BusinessException('院前病历不存在', ResponseCode::DATA_NOT_FOUND);
        }

        /** @var PatPatient|null $patient */
        $patient = PatPatient::query()->find($record->patient_id);

        $fourGroups = ClinRecordFourGroup::query()
            ->where('record_id', $record->id)
            ->orderBy('sort_no')
            ->get()
            ->groupBy('group_code');

        /** @var ClinVital|null $latestVital */
        $latestVital = ClinVital::query()
            ->where('patient_id', $record->patient_id)
            ->orderByDesc('measured_at')
            ->first();

        /** @var ClinNewsScore|null $latestNews */
        $latestNews = ClinNewsScore::query()
            ->where('patient_id', $record->patient_id)
            ->orderByDesc('calculated_at')
            ->first();

        return [
            'id' => (string) $record->id,
            'recordNo' => $record->record_no,
            'scope' => $record->scope,
            'recordType' => $record->record_type,
            'patientId' => (string) $record->patient_id,
            'patientName' => $patient?->name,
            'patientType' => $patient?->patient_type,
            'eventId' => $record->event_id === null ? null : (string) $record->event_id,
            'formProgress' => $record->form_progress,
            'chiefComplaint' => $record->chief_complaint,
            'presentIllness' => $record->present_illness,
            'pastHistory' => $record->past_history,
            'physicalExam' => $record->physical_exam,
            'diagnosis' => $record->diagnosis,
            'treatment' => $record->treatment,
            'fourGroups' => $fourGroups->flatten()->values()->map(fn (ClinRecordFourGroup $item) => [
                'groupCode' => $item->group_code,
                'groupName' => $item->group_name,
                'optionCode' => $item->option_code,
                'optionName' => $item->option_name,
            ])->all(),
            'latestVital' => $this->presentVital($latestVital),
            'latestNews' => $latestNews === null ? null : [
                'totalScore' => (int) $latestNews->total_score,
                'riskLevel' => $latestNews->risk_level,
                'calculatedAt' => $latestNews->calculated_at?->format('Y-m-d H:i:s'),
                'ruleVersion' => $latestNews->rule_version,
                'source' => $latestNews->source,
            ],
            'sourceSystem' => $record->source_system,
            'syncedAt' => $record->synced_at?->format('Y-m-d H:i:s'),
            'readOnly' => (bool) $record->read_only,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function presentVital(?ClinVital $vital): ?array
    {
        if ($vital === null) {
            return null;
        }

        return [
            'measuredAt' => $vital->measured_at?->format('Y-m-d H:i:s'),
            'hr' => $vital->hr,
            'rr' => $vital->rr,
            'spo2' => $vital->spo2,
            'temp' => $vital->temp !== null ? (float) $vital->temp : null,
            'sbp' => $vital->sbp,
            'dbp' => $vital->dbp,
            'consciousness' => $vital->consciousness,
            'oxygenTherapy' => $vital->oxygen_therapy !== null ? (bool) $vital->oxygen_therapy : null,
        ];
    }
}
