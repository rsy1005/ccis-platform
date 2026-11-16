<?php

namespace App\Services\Vehicle;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsAmbulance;
use App\Models\VehicleDevice;

/**
 * 车载设备状态上报（接口文档 01 §4.5.7，内部接口）。
 *
 * 上报设备在线状态并刷新视频流地址（短时效），在线时记录最近在线时间。
 */
class DeviceStatusIngestService
{
    /** 视频流地址短时效（秒）。 */
    public const STREAM_TTL_SECONDS = 300;

    /**
     * @param  array<string, mixed>  $data  snake_case（已校验）
     * @return array<string, mixed>
     */
    public function report(string $vehicleId, array $data): array
    {
        EmsAmbulance::query()->findOrFail($vehicleId);

        $device = VehicleDevice::query()
            ->where('ambulance_id', $vehicleId)
            ->where('device_code', $data['device_code'])
            ->first();

        if ($device === null) {
            throw new BusinessException('设备不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $now = now();
        $online = (bool) $data['online'];

        $updates = [
            'online' => $online,
            'updated_at' => $now,
        ];

        if ($online) {
            $updates['last_online_at'] = $now;
        }

        if (! empty($data['stream_url'] ?? null)) {
            $updates['stream_url'] = $data['stream_url'];
            $updates['stream_expire_at'] = $now->copy()->addSeconds(self::STREAM_TTL_SECONDS);
        }

        $device->forceFill($updates)->save();

        return [
            'vehicleId' => (string) $vehicleId,
            'deviceId' => (string) $device->id,
            'deviceCode' => $device->device_code,
            'online' => (bool) $device->online,
            'streamUrl' => $device->stream_url,
            'streamExpireAt' => $device->stream_expire_at?->format('Y-m-d H:i:s'),
            'lastOnlineAt' => $device->last_online_at?->format('Y-m-d H:i:s'),
            'updatedAt' => $device->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
