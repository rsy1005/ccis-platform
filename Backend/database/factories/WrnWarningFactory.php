<?php

namespace Database\Factories;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WrnWarning>
 */
class WrnWarningFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warning_no' => 'WRN'.fake()->unique()->numerify('################'),
            'severity' => WarningSeverity::CRITICAL->value,
            'category' => WarningCategory::LAB_CRITICAL->value,
            'warning_name' => '血钾危急值',
            'status' => WarningStatus::PENDING->value,
            'trigger_metric' => '血钾',
            'trigger_value' => '6.8 mmol/L',
            'threshold' => '>6.0 mmol/L',
            'triggered_at' => now(),
            'source' => 'RULE',
            'version' => 0,
        ];
    }

    /**
     * 指定患者与归属科室。
     *
     * @return $this
     */
    public function forPatient(int $patientId, ?int $orgId = null, ?int $deptId = null, ?string $bedNo = null): static
    {
        return $this->state(fn (array $attributes) => [
            'patient_id' => $patientId,
            'org_id' => $orgId,
            'dept_id' => $deptId,
            'bed_no' => $bedNo,
        ]);
    }

    /**
     * @return $this
     */
    public function status(WarningStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status->value,
        ]);
    }
}
