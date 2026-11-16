<?php

namespace App\Services\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\VehicleDevice;

/**
 * 车载设备查询（接口文档 01 §4.5.6）。
 *
 * 只读；不提供设备新增/绑定入口。
 */
class VehicleDeviceQueryService
{
    public function list(string $vehicleId): array
    {
        EmsAmbulance::query()->findOrFail($vehicleId);

        $devices = VehicleDevice::query()
            ->select([
                'id', 'device_code', 'device_type', 'name', 'online',
                'stream_url', 'stream_expire_at', 'last_online_at', 'sync_status',
            ])
            ->where('ambulance_id', $vehicleId)
            ->orderBy('id')
            ->get();

        return [
            'list' => $devices->map(fn (VehicleDevice $device) => [
                'id' => (string) $device->id,
                'deviceCode' => $device->device_code,
                'deviceType' => $device->device_type,
                'name' => $device->name,
                'online' => (bool) $device->online,
                'streamUrl' => $device->stream_url,
                'streamExpireAt' => $device->stream_expire_at?->format('Y-m-d H:i:s'),
                'lastOnlineAt' => $device->last_online_at?->format('Y-m-d H:i:s'),
                'syncStatus' => $device->sync_status,
            ])->values()->all(),
        ];
    }
}
