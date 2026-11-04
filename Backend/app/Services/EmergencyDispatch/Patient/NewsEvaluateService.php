<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\ClinNewsScore;
use App\Models\ClinNewsScoreItem;
use App\Models\ClinVital;
use App\Models\PatPatient;

/**
 * NEWS 评分计算（POST /internal/v1/patients/{patientId}/news/evaluate，
 * 接口文档 01 §4.4.10）。
 *
 * NEWS2 规则；数据不足不凑分（insufficientData=true 时总分为已知项合计）；
 * 评分与单项均落库，供 4.4.11/4.4.12 查询。
 */
class NewsEvaluateService
{
    /** 规则版本，随规则调整递增 */
    public const RULE_VERSION = 'NEWS2-V1';

    /**
     * 人工/系统触发评分。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function evaluate(array $data): array
    {
        $patientId = (int) $data['patientId'];

        $this->assertPatient($patientId);

        return $this->compute(
            $patientId,
            [
                'hr' => $data['hr'] ?? null,
                'rr' => $data['rr'] ?? null,
                'spo2' => $data['spo2'] ?? null,
                'temp' => $data['temp'] ?? null,
                'sbp' => $data['sbp'] ?? null,
                'consciousness' => $data['consciousness'] ?? null,
                'oxygenTherapy' => $data['oxygenTherapy'] ?? null,
            ],
            $data['source'] ?? 'SYSTEM',
            null
        );
    }

    /**
     * 体征写入后联动评分。
     *
     * @return array<string, mixed>
     */
    public function evaluateForVital(ClinVital $vital, string $source = 'SYSTEM'): array
    {
        return $this->compute(
            (int) $vital->patient_id,
            [
                'hr' => $vital->hr,
                'rr' => $vital->rr,
                'spo2' => $vital->spo2,
                'temp' => $vital->temp,
                'sbp' => $vital->sbp,
                'consciousness' => $vital->consciousness,
                'oxygenTherapy' => $vital->oxygen_therapy === null ? null : (bool) $vital->oxygen_therapy,
            ],
            $source,
            (int) $vital->id
        );
    }

    /**
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    private function compute(int $patientId, array $inputs, string $source, ?int $vitalId): array
    {
        $definitions = [
            ['code' => 'RR', 'name' => '呼吸频率', 'value' => $inputs['rr'], 'score' => $this->rrScore($inputs['rr'])],
            ['code' => 'SPO2', 'name' => '血氧饱和度', 'value' => $inputs['spo2'], 'score' => $this->spo2Score($inputs['spo2'])],
            ['code' => 'OXYGEN', 'name' => '氧疗', 'value' => $inputs['oxygenTherapy'], 'score' => $this->oxygenScore($inputs['oxygenTherapy'])],
            ['code' => 'TEMP', 'name' => '体温', 'value' => $inputs['temp'], 'score' => $this->tempScore($inputs['temp'])],
            ['code' => 'SBP', 'name' => '收缩压', 'value' => $inputs['sbp'], 'score' => $this->sbpScore($inputs['sbp'])],
            ['code' => 'HR', 'name' => '心率', 'value' => $inputs['hr'], 'score' => $this->hrScore($inputs['hr'])],
            ['code' => 'CONSCIOUSNESS', 'name' => '意识', 'value' => $inputs['consciousness'], 'score' => $this->consciousnessScore($inputs['consciousness'])],
        ];

        $known = array_filter($definitions, fn (array $item) => $item['value'] !== null);
        $insufficient = count($known) < count($definitions);

        $total = array_sum(array_map(fn (array $item) => $item['score'], $known));

        /** @var ClinNewsScore $score */
        $score = ClinNewsScore::query()->create([
            'patient_id' => $patientId,
            'vital_id' => $vitalId,
            'total_score' => $total,
            'risk_level' => $this->riskLevel($total),
            'rule_version' => self::RULE_VERSION,
            'insufficient_data' => $insufficient,
            'source' => $source,
            'calculated_at' => now(),
            'created_at' => now(),
        ]);

        foreach (array_values($known) as $index => $item) {
            ClinNewsScoreItem::query()->create([
                'score_id' => $score->id,
                'item_code' => $item['code'],
                'item_name' => $item['name'],
                'value' => $this->stringify($item['value']),
                'score' => $item['score'],
                'sort_no' => $index + 1,
                'created_at' => now(),
            ]);
        }

        return [
            'id' => (string) $score->id,
            'patientId' => (string) $score->patient_id,
            'totalScore' => $total,
            'riskLevel' => $score->risk_level,
            'insufficientData' => $insufficient,
            'items' => array_map(fn (array $item) => [
                'itemCode' => $item['code'],
                'itemName' => $item['name'],
                'value' => $this->stringify($item['value']),
                'score' => $item['score'],
            ], array_values($known)),
            'inputsSnapshot' => array_map(fn ($value) => $this->stringify($value), array_filter($inputs, fn ($value) => $value !== null)),
            'calculatedAt' => $score->calculated_at?->format('Y-m-d H:i:s'),
            'ruleVersion' => $score->rule_version,
        ];
    }

    private function rrScore($rr): int
    {
        return match (true) {
            $rr === null => 0,
            $rr <= 8 => 3,
            $rr <= 11 => 1,
            $rr <= 20 => 0,
            $rr <= 24 => 2,
            default => 3,
        };
    }

    private function spo2Score($spo2): int
    {
        return match (true) {
            $spo2 === null => 0,
            $spo2 <= 91 => 3,
            $spo2 <= 93 => 2,
            $spo2 <= 95 => 1,
            default => 0,
        };
    }

    private function oxygenScore($oxygen): int
    {
        return match (true) {
            $oxygen === null => 0,
            (bool) $oxygen => 2,
            default => 0,
        };
    }

    private function tempScore($temp): int
    {
        return match (true) {
            $temp === null => 0,
            $temp <= 35.0 => 3,
            $temp <= 36.0 => 1,
            $temp <= 38.0 => 0,
            $temp <= 39.0 => 1,
            default => 2,
        };
    }

    private function sbpScore($sbp): int
    {
        return match (true) {
            $sbp === null => 0,
            $sbp <= 90 => 3,
            $sbp <= 100 => 2,
            $sbp <= 110 => 1,
            $sbp <= 219 => 0,
            default => 3,
        };
    }

    private function hrScore($hr): int
    {
        return match (true) {
            $hr === null => 0,
            $hr <= 40 => 3,
            $hr <= 50 => 1,
            $hr <= 90 => 0,
            $hr <= 110 => 1,
            $hr <= 130 => 2,
            default => 3,
        };
    }

    private function consciousnessScore($consciousness): int
    {
        return match ($consciousness) {
            null => 0,
            'ALERT' => 0,
            default => 3,
        };
    }

    private function riskLevel(int $total): string
    {
        return match (true) {
            $total === 0 => 'LOW',
            $total <= 4 => 'LOW_MEDIUM',
            $total <= 6 => 'MEDIUM',
            default => 'HIGH',
        };
    }

    private function stringify(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }

    private function assertPatient(int $patientId): void
    {
        if (! PatPatient::query()->where('id', $patientId)->exists()) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
        }
    }
}
