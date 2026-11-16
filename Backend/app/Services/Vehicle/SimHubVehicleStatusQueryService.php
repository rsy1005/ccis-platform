<?php

namespace App\Services\Vehicle;

use App\Models\EmsAmbulance;
use App\Services\Simhub\SimHubClient;

/**
 * 车辆状态实时查询（G-03 GET /internal/v1/vehicles/{code}/status，接口文档 §5.3）。
 *
 * 透传模拟器 ACC 开关 / 车门开闭 / 供电来源；ems_ambulance 无对应列，
 * 不入库，详情页按需实时查、用完即弃。
 */
class SimHubVehicleStatusQueryService
{
    public function __construct(
        private readonly SimHubClient $client,
        private readonly SimHubVehicleContextResolver $vehicles,
    ) {}

    /**
     * @return array{accStatus: mixed, doorStatus: mixed, powerStatus: mixed}
     */
    public function get(string $vehicleId): array
    {
        /** @var EmsAmbulance $vehicle */
        $vehicle = $this->vehicles->vehicle($vehicleId);

        $data = $this->client->vehicleStatus(
            $vehicle->vehicle_code,
            $this->vehicles->deviceCode($vehicle),
        );

        return [
            'accStatus' => $data['accStatus'] ?? null,
            'doorStatus' => $data['doorStatus'] ?? null,
            'powerStatus' => $data['powerStatus'] ?? null,
        ];
    }
}