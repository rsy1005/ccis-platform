<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\EmergencyDispatch\Patient\PatientSummaryRequest;
use App\Models\ClinNewsScore;
use App\Models\ClinRecord;
use App\Models\ClinVital;
use App\Models\CstConsultation;
use App\Models\CstOpinion;
use App\Models\PatPatient;
use App\Models\TrfTransfer;
use App\Models\WrnWarning;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * 患者统一情况摘要（GET /api/v1/patients/{patientId}/summary，接口文档 01 §4.4.17）。
 *
 * 大屏右侧一屏：主档/标识 + 最新 NEWS 与风险 + 体征趋势窗口 +
 * 检查/处置/意见/风险/待办五个信息块；每块最多 5 条，超出标记 truncated。
 */
class PatientSummaryService
{
    /** 每个信息块最大条数 */
    private const BLOCK_LIMIT = 5;

    public function __construct(
        private readonly PatientSummaryRecordBlocksService $recordBlocks
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(PatientSummaryRequest $request): array
    {
        $patientId = (int) $request->route('patientId');
        $eventId = $request->input('eventId');
        $windowHours = (int) ($request->input('windowHours') ?? 24);

        /** @var PatPatient|null $patient */
        $patient = PatPatient::query()->find($patientId);

        if ($patient === null) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND, null, ResponseCode::DATA_NOT_FOUND->httpStatus());
        }

        $chiefComplaint = ClinRecord::query()
            ->where('patient_id', $patientId)
            ->when($eventId !== null, fn ($q) => $q->where('event_id', $eventId))
            ->whereNotNull('chief_complaint')
            ->orderByDesc('occurred_at')
            ->value('chief_complaint');

        /** @var ClinNewsScore|null $latestNews */
        $latestNews = ClinNewsScore::query()
            ->where('patient_id', $patientId)
            ->orderByDesc('calculated_at')
            ->first();

        $warnings = WrnWarning::query()
            ->where('patient_id', $patientId)
            ->whereIn('status', ['PENDING', 'PROCESSING'])
            ->orderByDesc('triggered_at')
            ->get();

        $since = now()->subHours($windowHours);

        $vitals = ClinVital::query()
            ->where('patient_id', $patientId)
            ->where('measured_at', '>=', $since)
            ->orderBy('measured_at')
            ->get();

        $newsSeries = ClinNewsScore::query()
            ->where('patient_id', $patientId)
            ->where('calculated_at', '>=', $since)
            ->orderBy('calculated_at')
            ->get();

        // 4.4.17：blocks 固定顺序 EXAM / TREATMENT / OPINION / RISK / TODO；
        // 各段独立取数，任一段失败不影响其他段（missingReason=SOURCE_UNAVAILABLE）。
        $blocks = [
            'EXAM' => $this->safeBlock('EXAM', '检查', fn () => $this->records($patientId, $eventId, ['EXAM'])),
            'TREATMENT' => $this->safeBlock('TREATMENT', '处置', fn () => $this->records($patientId, $eventId, ['TREATMENT', 'MEDICATION'])),
            'OPINION' => $this->safeBlock('OPINION', '会诊意见', fn () => $this->opinions($patientId)),
            'RISK' => $this->safeBlock('RISK', '风险', fn () => $this->riskBlock($warnings)),
            'TODO' => $this->safeBlock('TODO', '未完成事项', fn () => $this->todos($patientId)),
        ];

        return [
            'patientId' => (string) $patient->id,
            'patientNo' => $patient->patient_no,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'age' => $patient->age,
            'ageUnit' => $patient->age_unit,
            'identityStatus' => $patient->identity_status,
            'stage' => $patient->stage,
            'header' => [
                'chiefComplaint' => $chiefComplaint,
                'newsLatest' => $latestNews?->total_score === null ? null : (int) $latestNews->total_score,
                'newsRisk' => $this->newsRisk($latestNews?->risk_level),
                'riskLevel' => $this->riskLevel($warnings),
                'openTodoCount' => count($blocks['TODO']['items']),
            ],
            'vitalsTrend' => [
                'windowHours' => $windowHours,
                'latest' => $this->latestVital($patientId),
                'series' => $vitals->map(fn (ClinVital $vital) => [
                    'at' => $vital->measured_at?->format('Y-m-d H:i:s'),
                    'hr' => $vital->hr,
                    'rr' => $vital->rr,
                    'spo2' => $vital->spo2,
                    'temp' => $vital->temp !== null ? (float) $vital->temp : null,
                    'sbp' => $vital->sbp,
                    'dbp' => $vital->dbp,
                ])->values()->all(),
                'newsSeries' => $newsSeries->map(fn (ClinNewsScore $score) => [
                    'at' => $score->calculated_at?->format('Y-m-d H:i:s'),
                    'score' => (int) $score->total_score,
                ])->values()->all(),
                'missingReason' => $vitals->isEmpty() ? 'NO_RECORD' : null,
            ],
            // 外层保持按 key 索引的关联数组（既有前端与测试契约），每段内含 key 字段。
            'blocks' => $blocks,
            // 4.4.17 契约扩展：记录类子块（NEWS 历史/院前病历/病程/用药/护理），
            // 聚合逻辑在 PatientSummaryRecordBlocksService，详见其类注释
            ...$this->recordBlocks->build($patientId),
            'sources' => $this->sources($patientId),
            'generatedAt' => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 段级兜底：单段取数失败不影响整体（4.4.17 业务规则），
     * 失败段返回 missingReason=SOURCE_UNAVAILABLE。
     *
     * @param  callable(): array<string, mixed>  $resolver
     * @return array<string, mixed>
     */
    private function safeBlock(string $key, string $title, callable $resolver): array
    {
        try {
            $block = $resolver();
        } catch (\Throwable $e) {
            Log::channel('business')->warning('患者摘要分段取数失败', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);

            return [
                'key' => $key,
                'title' => $title,
                'summary' => null,
                'items' => [],
                'truncated' => false,
                'sources' => [],
                'missingReason' => 'SOURCE_UNAVAILABLE',
            ];
        }

        return array_merge([
            'key' => $key,
            'title' => $title,
        ], $block);
    }

    /**
     * 检查/处置块：clin_record 子记录。
     *
     * @param  array<int, string>  $types
     * @return array<string, mixed>
     */
    private function records(int $patientId, int|string|null $eventId, array $types): array
    {
        $query = ClinRecord::query()
            ->where('patient_id', $patientId)
            ->whereIn('record_type', $types)
            ->orderByDesc('occurred_at');

        $total = (clone $query)->toBase()->count();

        $items = $query->limit(self::BLOCK_LIMIT + 1)->get()
            ->take(self::BLOCK_LIMIT)
            ->map(fn (ClinRecord $record) => [
                'label' => $record->record_type,
                'value' => $record->chief_complaint ?? mb_substr((string) $record->content, 0, 50),
                'at' => $record->occurred_at?->format('Y-m-d H:i:s'),
            ])
            ->values();

        return [
            'summary' => $items->isNotEmpty() ? $items->first()['value'] : null,
            'items' => $items->all(),
            'truncated' => $total > self::BLOCK_LIMIT,
            'sources' => $query->limit(self::BLOCK_LIMIT)->get()
                ->map(fn (ClinRecord $record) => [
                    'system' => $record->source_system ?? 'LOCAL',
                    'recordId' => $record->record_no,
                    'at' => $record->occurred_at?->format('Y-m-d H:i:s'),
                ])
                ->values()
                ->all(),
            'missingReason' => $total === 0 ? 'NO_RECORD' : null,
        ];
    }

    /**
     * 过程意见块：患者会诊单下的过程意见。
     *
     * @return array<string, mixed>
     */
    private function opinions(int $patientId): array
    {
        $consultationIds = CstConsultation::query()
            ->select('id')
            ->where('patient_id', $patientId);

        $total = CstOpinion::query()
            ->whereIn('consultation_id', $consultationIds)
            ->toBase()
            ->count();

        $rows = CstOpinion::query()
            ->whereIn('consultation_id', $consultationIds)
            ->orderByDesc('recorded_at')
            ->limit(self::BLOCK_LIMIT)
            ->get();

        $items = $rows->map(fn (CstOpinion $opinion) => [
            'label' => $opinion->recorder_name ?? '会诊意见',
            'value' => $opinion->content,
            'at' => $opinion->recorded_at?->format('Y-m-d H:i:s'),
        ])->values();

        return [
            'summary' => $items->isNotEmpty() ? $items->first()['value'] : null,
            'items' => $items->all(),
            'truncated' => $total > self::BLOCK_LIMIT,
            'sources' => $rows->map(fn (CstOpinion $opinion) => [
                'system' => 'LOCAL',
                'recordId' => (string) $opinion->id,
                'at' => $opinion->recorded_at?->format('Y-m-d H:i:s'),
            ])->values()->all(),
            'missingReason' => $total === 0 ? 'NO_RECORD' : null,
        ];
    }

    /**
     * 风险块：未闭环预警。
     *
     * @param  \Illuminate\Support\Collection<int, WrnWarning>  $warnings
     * @return array<string, mixed>
     */
    private function riskBlock(Collection $warnings): array
    {
        $items = $warnings
            ->take(self::BLOCK_LIMIT)
            ->map(fn (WrnWarning $warning) => [
                'label' => $warning->warning_name,
                'value' => $warning->description,
                'at' => $warning->triggered_at?->format('Y-m-d H:i:s'),
            ])
            ->values();

        return [
            'summary' => $items->isNotEmpty() ? $items->first()['value'] : null,
            'items' => $items->all(),
            'truncated' => $warnings->count() > self::BLOCK_LIMIT,
            'sources' => $warnings->take(self::BLOCK_LIMIT)->map(fn (WrnWarning $warning) => [
                'system' => 'LOCAL',
                'recordId' => $warning->warning_no,
                'at' => $warning->triggered_at?->format('Y-m-d H:i:s'),
            ])->values()->all(),
            'missingReason' => $warnings->isEmpty() ? 'NO_RECORD' : null,
        ];
    }

    /**
     * 待办块：检验未回报 + 转运未完成。
     *
     * @return array<string, mixed>
     */
    private function todos(int $patientId): array
    {
        $items = [];

        $pendingExams = ClinRecord::query()
            ->where('patient_id', $patientId)
            ->where('record_type', 'EXAM')
            ->where('review_status', 'PENDING')
            ->orderByDesc('occurred_at')
            ->limit(self::BLOCK_LIMIT)
            ->get();

        foreach ($pendingExams as $exam) {
            $items[] = [
                'label' => '检验',
                'value' => $exam->chief_complaint ?? mb_substr((string) $exam->content, 0, 50),
                'at' => null,
            ];
        }

        $transfers = TrfTransfer::query()
            ->where('patient_id', $patientId)
            ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
            ->orderByDesc('created_at')
            ->limit(self::BLOCK_LIMIT)
            ->get();

        foreach ($transfers as $transfer) {
            $items[] = [
                'label' => '转运交接确认',
                'value' => (string) $transfer->status,
                'at' => null,
            ];
        }

        $total = count($items);

        return [
            'summary' => $items !== []
                ? implode('；', array_slice(array_map(fn (array $item) => $item['value'], $items), 0, 2))
                : null,
            'items' => array_slice($items, 0, self::BLOCK_LIMIT),
            'truncated' => $total > self::BLOCK_LIMIT,
            'sources' => [],
            'missingReason' => $total === 0 ? 'NO_RECORD' : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function latestVital(int $patientId): ?array
    {
        /** @var ClinVital|null $vital */
        $vital = ClinVital::query()
            ->where('patient_id', $patientId)
            ->orderByDesc('measured_at')
            ->first();

        if ($vital === null) {
            return null;
        }

        return [
            'recordedAt' => $vital->measured_at?->format('Y-m-d H:i:s'),
            'hr' => $vital->hr,
            'rr' => $vital->rr,
            'spo2' => $vital->spo2,
            'temp' => $vital->temp !== null ? (float) $vital->temp : null,
            'sbp' => $vital->sbp,
            'dbp' => $vital->dbp,
        ];
    }

    private function newsRisk(?string $riskLevel): ?string
    {
        return match ($riskLevel) {
            'LOW', 'LOW_MEDIUM' => 'LOW',
            'MEDIUM' => 'MEDIUM',
            'HIGH' => 'HIGH',
            default => null,
        };
    }

    /**
     * 患者当前风险 = 未闭环预警的最高严重级别。
     *
     * @param  \Illuminate\Support\Collection<int, WrnWarning>  $warnings
     */
    private function riskLevel(Collection $warnings): ?string
    {
        $levels = $warnings
            ->map(fn (WrnWarning $warning) => strtoupper((string) $warning->severity?->value))
            ->filter();

        if ($levels->isEmpty()) {
            return null;
        }

        if ($levels->contains(fn (string $level) => str_contains($level, 'CRITICAL') || str_contains($level, 'RED') || str_contains($level, 'HIGH'))) {
            return 'HIGH';
        }

        if ($levels->contains(fn (string $level) => str_contains($level, 'MEDIUM') || str_contains($level, 'YELLOW'))) {
            return 'MEDIUM';
        }

        return 'LOW';
    }

    /**
     * 摘要数据来源（去重）。
     *
     * @return array<int, string>
     */
    private function sources(int $patientId): array
    {
        $systems = ClinRecord::query()
            ->where('patient_id', $patientId)
            ->whereNotNull('source_system')
            ->distinct()
            ->pluck('source_system');

        return $systems->push('LOCAL')->unique()->values()->all();
    }
}
