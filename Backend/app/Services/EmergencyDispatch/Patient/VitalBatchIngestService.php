<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Models\ClinVital;
use App\Models\PatPatient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 体征批量写入（POST /internal/v1/vitals/batch，接口文档 01 §4.4.9）。
 *
 * 监护设备/急救车/HIS 批量推送；sourceId 幂等去重（已存在自动跳过）；
 * 写入后按患者触发一次 NEWS 评分（取每位患者最后一个点）。
 */
class VitalBatchIngestService
{
    public function __construct(
        private readonly NewsEvaluateService $newsEvaluateService
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function batch(array $items): array
    {
        [$inserted, $ignored, $latestVitals] = DB::transaction(function () use ($items) {
            $inserted = 0;
            $ignored = 0;
            /** @var array<int, ClinVital> $latestVitals 按 patient_id 归并最新一条 */
            $latestVitals = [];

            foreach ($items as $item) {
                $patientId = (int) $item['patientId'];

                if (! PatPatient::query()->where('id', $patientId)->exists()) {
                    $ignored++;

                    continue;
                }

                // 幂等：同一来源系统 + 来源记录号只落一次
                if (($item['sourceId'] ?? null) !== null
                    && ClinVital::query()
                        ->where('source_system', $item['sourceSystem'] ?? null)
                        ->where('source_id', $item['sourceId'])
                        ->exists()) {
                    $ignored++;

                    continue;
                }

                /** @var ClinVital $vital */
                $vital = ClinVital::query()->create([
                    'patient_id' => $patientId,
                    'measured_at' => $item['measuredAt'],
                    'hr' => $item['hr'] ?? null,
                    'rr' => $item['rr'] ?? null,
                    'spo2' => $item['spo2'] ?? null,
                    'temp' => $item['temp'] ?? null,
                    'sbp' => $item['sbp'] ?? null,
                    'dbp' => $item['dbp'] ?? null,
                    'consciousness' => $item['consciousness'] ?? null,
                    'oxygen_therapy' => array_key_exists('oxygenTherapy', $item) && $item['oxygenTherapy'] !== null
                        ? (bool) $item['oxygenTherapy']
                        : null,
                    'source' => $item['source'] ?? 'DEVICE',
                    'source_system' => $item['sourceSystem'] ?? null,
                    'source_id' => $item['sourceId'] ?? null,
                    'created_at' => now(),
                ]);

                $latestVitals[$patientId] = $vital;
                $inserted++;
            }

            return [$inserted, $ignored, $latestVitals];
        });

        // 每位患者用最后一个点触发一次 NEWS 评分
        $newsScoreId = null;

        foreach ($latestVitals as $vital) {
            $result = $this->newsEvaluateService->evaluateForVital($vital);
            $newsScoreId = $result['id'];
        }

        $newsTriggered = $latestVitals !== [];

        Log::channel('business')->info('体征批量写入', [
            'accepted' => count($items),
            'inserted' => $inserted,
            'ignored' => $ignored,
            'news_triggered' => $newsTriggered,
        ]);

        return [
            'accepted' => count($items),
            'inserted' => $inserted,
            'ignored' => $ignored,
            'newsTriggered' => $newsTriggered,
            'newsScoreId' => $newsScoreId,
            'receivedAt' => now()->format('Y-m-d H:i:s'),
        ];
    }
}
