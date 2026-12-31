<?php

namespace App\Services\Warning\Concerns;

use App\Models\WrnWarning;

/**
 * 预警台账行 → 接口契约字段映射（接口文档 02 §4.1.2）。
 *
 * 契约键名与数据库列名不一致（warningNo/warning_no 等），且患者/科室要取展示名，
 * 无法依赖模型自动序列化，必须显式映射。
 */
trait MapsWarningRow
{
    /**
     * @return array<string, mixed>
     */
    protected function mapLedgerRow(WrnWarning $warning): array
    {
        return [
            'id' => (string) $warning->id,
            'warningNo' => $warning->warning_no,
            'severity' => $warning->severity?->value,
            'category' => $warning->category?->value,
            'warningName' => $warning->warning_name,
            'patientId' => $warning->patient_id !== null ? (string) $warning->patient_id : null,
            'patientName' => $warning->patient?->name,
            'gender' => $warning->patient?->gender,
            'age' => $warning->patient?->age,
            'orgName' => $warning->organization?->name,
            'deptId' => $warning->dept_id !== null ? (string) $warning->dept_id : null,
            'deptName' => $warning->department?->name,
            'bedNo' => $warning->bed_no,
            'triggerMetric' => $warning->trigger_metric,
            'status' => $warning->status?->value,
            'handlerName' => $warning->handler_name,
            'triggeredAt' => $warning->triggered_at?->format('Y-m-d H:i:s'),
            'handledAt' => $warning->handled_at?->format('Y-m-d H:i:s'),
            'version' => (int) $warning->version,
        ];
    }
}
