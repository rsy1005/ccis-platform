<?php

namespace App\Services\Device\Concerns;

use App\Enums\DeviceType;
use App\Models\DevDevice;

/**
 * 设备行 → 接口契约字段映射（接口文档 02 §4.4.1 / §4.4.2）。
 *
 * 列表与详情的输出字段一致（详情多 streamUrl），收敛在此避免两处手写漂移。
 * 契约键名（code/type/bedNo…）与数据库列名（device_code/device_type/bed_no…）
 * 不一致，无法用模型自动序列化代替，必须显式映射。
 */
trait MapsDeviceRow
{
    /**
     * @return array<string, mixed>
     */
    protected function mapDevice(DevDevice $device, bool $withStream = false): array
    {
        $row = [
            'id' => (string) $device->id,
            'code' => $device->device_code,
            'name' => $device->name,
            'type' => $device->device_type?->value,
            'model' => $device->model,
            'orgId' => $device->org_id !== null ? (string) $device->org_id : null,
            'orgName' => $device->organization?->name,
            'deptId' => $device->dept_id !== null ? (string) $device->dept_id : null,
            'deptName' => $device->department?->name,
            'bedId' => $device->bed_id !== null ? (string) $device->bed_id : null,
            'bedNo' => $device->bed?->bed_no,
            'patientId' => $device->patient_id !== null ? (string) $device->patient_id : null,
            'patientName' => $device->patient?->name,
            'status' => $device->status?->value,
            'collectionStatus' => $device->collection_status?->value,
            'extSource' => $device->ext_source,
            'extId' => $device->ext_id,
            'syncedAt' => $device->synced_at?->format('Y-m-d H:i:s'),
            'syncStatus' => $device->sync_status?->value,
            'updatedAt' => $device->updated_at?->format('Y-m-d H:i:s'),
        ];

        // CAMERA 类型返回流地址（短时效现签，DB 现值直返，不进 OSS —— 决议 Q16）
        if ($withStream && $device->device_type === DeviceType::CAMERA) {
            $row['streamUrl'] = $device->stream_url;
        }

        return $row;
    }
}
