<?php

namespace App\Services\Vehicle;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsAmbulance;
use App\Models\VehicleDevice;
use Illuminate\Support\Facades\Log;

/**
 * 对外接口车辆 ID → 模拟器调用上下文（vehicleCode + 车载终端 deviceCode）。
 *
 * 车辆 ID 是本地 ems_ambulance 主键；deviceCode 优先取
 * ems_vehicle_device.device_type=TERMINAL 的登记值，未登记时按模拟器
 * 命名规则 TERM-{vehicleCode} 推导，保证无终端台账时仍可联调。
 */
class SimHubVehicleContextResolver
{
    public function vehicle(string $vehicleId): EmsAmbulance
    {
        $vehicle = EmsAmbulance::query()
            ->select(['id', 'vehicle_code'])
            ->find($vehicleId);

        if ($vehicle === null) {
            throw new BusinessException('车辆不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $vehicle;
    }

    public function deviceCode(EmsAmbulance $vehicle): string
    {
        $deviceCode = VehicleDevice::query()
            ->where('ambulance_id', $vehicle->id)
            ->where('device_type', 'TERMINAL')
            ->value('device_code');

        if ($deviceCode !== null && $deviceCode !== '') {
            return $deviceCode;
        }

        Log::channel('business')->warning('车辆未登记车载终端，按模拟器命名规则推导 deviceCode', [
            'vehicle_id' => (string) $vehicle->id,
            'vehicle_code' => $vehicle->vehicle_code,
        ]);

        return 'TERM-'.$vehicle->vehicle_code;
    }
}
