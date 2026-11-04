<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Models\ClinMedicationRecord;
use App\Models\ClinNewsScore;
use App\Models\ClinNursingRecord;
use App\Models\ClinRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * 患者统一摘要——记录类子块聚合（4.4.17 契约扩展）。
 *
 * NEWS 历史 / 院前病历 / 病程（病历子记录）/ 用药 / 护理 各取最近 5 条的
 * 摘要块（total + items + truncated + missingReason），详细浏览走各自
 * 独立分页接口（news/history、prehospital-records、clinical-records、
 * medication-records、nursing-records）。只做聚合与摘要，不产生新临床结论。
 */
class PatientSummaryRecordBlocksService
{
    /** 每个子块最大条数 */
    private const BLOCK_LIMIT = 5;

    /**
     * @return array<string, mixed>
     */
    public function build(int $patientId): array
    {
        return [
            'newsHistory' => $this->newsHistory($patientId),
            'prehospitalRecords' => $this->prehospitalRecords($patientId),
            'courseRecords' => $this->courseRecords($patientId),
            'medicationRecords' => $this->medicationRecords($patientId),
            'nursingRecords' => $this->nursingRecords($patientId),
        ];
    }

    /**
     * NEWS 评分历史（clin_news_score，跨窗口取最近 5 条）。
     *
     * @return array<string, mixed>
     */
    private function newsHistory(int $patientId): array
    {
        return $this->fetch(
            ClinNewsScore::query()
                ->where('patient_id', $patientId)
                ->orderByDesc('calculated_at')
                ->orderByDesc('id'),
            fn (ClinNewsScore $score) => [
                'id' => (string) $score->id,
                'totalScore' => (int) $score->total_score,
                'riskLevel' => $score->risk_level,
                'calculatedAt' => $score->calculated_at?->format('Y-m-d H:i:s'),
                'source' => $score->source,
            ],
        );
    }

    /**
     * 院前病历摘要（clin_record scope=PREHOSPITAL）。
     *
     * @return array<string, mixed>
     */
    private function prehospitalRecords(int $patientId): array
    {
        return $this->fetch(
            ClinRecord::query()
                ->where('patient_id', $patientId)
                ->where('scope', 'PREHOSPITAL')
                ->orderByDesc('occurred_at')
                ->orderByDesc('id'),
            fn (ClinRecord $record) => [
                'id' => (string) $record->id,
                'recordNo' => $record->record_no,
                'recordType' => $record->record_type,
                'chiefComplaint' => $record->chief_complaint,
                'occurredAt' => $record->occurred_at?->format('Y-m-d H:i:s'),
                'sourceSystem' => $record->source_system ?? 'LOCAL',
            ],
        );
    }

    /**
     * 病程/病历子记录摘要（clin_record scope=INPATIENT）。
     *
     * @return array<string, mixed>
     */
    private function courseRecords(int $patientId): array
    {
        return $this->fetch(
            ClinRecord::query()
                ->where('patient_id', $patientId)
                ->where('scope', 'INPATIENT')
                ->orderByDesc('occurred_at')
                ->orderByDesc('id'),
            fn (ClinRecord $record) => [
                'id' => (string) $record->id,
                'recordNo' => $record->record_no,
                'recordType' => $record->record_type,
                'content' => $record->content,
                'operatorName' => $record->operator_name,
                'occurredAt' => $record->occurred_at?->format('Y-m-d H:i:s'),
                'sourceSystem' => $record->source_system ?? 'LOCAL',
            ],
        );
    }

    /**
     * 用药记录摘要（clin_medication_record）。
     *
     * @return array<string, mixed>
     */
    private function medicationRecords(int $patientId): array
    {
        return $this->fetch(
            ClinMedicationRecord::query()
                ->where('patient_id', $patientId)
                ->orderByDesc('executed_at')
                ->orderByDesc('id'),
            fn (ClinMedicationRecord $record) => [
                'id' => (string) $record->id,
                'recordNo' => $record->record_no,
                'drugName' => $record->drug_name,
                'dosage' => $record->dosage !== null ? (float) $record->dosage : null,
                'unit' => $record->unit,
                'route' => $record->route,
                'frequency' => $record->frequency,
                'executedAt' => $record->executed_at?->format('Y-m-d H:i:s'),
                'executorName' => $record->executor_name,
                'execStatus' => $record->exec_status,
            ],
        );
    }

    /**
     * 护理记录摘要（clin_nursing_record）。
     *
     * @return array<string, mixed>
     */
    private function nursingRecords(int $patientId): array
    {
        return $this->fetch(
            ClinNursingRecord::query()
                ->where('patient_id', $patientId)
                ->orderByDesc('executed_at')
                ->orderByDesc('id'),
            fn (ClinNursingRecord $record) => [
                'id' => (string) $record->id,
                'recordNo' => $record->record_no,
                'nursingItem' => $record->nursing_item,
                'nursingLevel' => $record->nursing_level,
                'content' => $record->content,
                'executedAt' => $record->executed_at?->format('Y-m-d H:i:s'),
                'executorName' => $record->executor_name,
                'execStatus' => $record->exec_status,
            ],
        );
    }

    /**
     * 统一取数：真实 total + 最近 5 条 + truncated + missingReason。
     *
     * @param  Builder  $query  已含过滤与排序的查询
     * @param  callable(ClinNewsScore|ClinRecord|ClinMedicationRecord|ClinNursingRecord): array<string, mixed>  $map
     * @return array<string, mixed>
     */
    private function fetch(Builder $query, callable $map): array
    {
        $total = (clone $query)->toBase()->count();

        /** @var Collection<int, mixed> $rows */
        $rows = $query->limit(self::BLOCK_LIMIT)->get();

        return [
            'total' => $total,
            'items' => $rows->map($map)->values()->all(),
            'truncated' => $total > self::BLOCK_LIMIT,
            'missingReason' => $total === 0 ? 'NO_RECORD' : null,
        ];
    }
}
