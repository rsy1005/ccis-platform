<?php

namespace App\Services\Device;

use App\Models\DevDevice;
use App\Services\Device\Concerns\MapsDeviceRow;

/**
 * 设备详情（接口文档 02 §4.4.2）。
 *
 * 不存在或已软删的设备由 findOrFail 抛 ModelNotFoundException，
 * 全局异常处理器统一映射为 30001 / 404。
 */
class DeviceDetailService
{
    use MapsDeviceRow;

    /**
     * @return array<string, mixed>
     */
    public function handle(string $id): array
    {
        $device = DevDevice::query()
            ->with([
                'organization:id,name',
                'department:id,name',
                'bed:id,bed_no',
                'patient:id,name',
            ])
            ->findOrFail($id);

        return $this->mapDevice($device, withStream: true);
    }
}
