<?php

namespace App\Services\Vehicle;

use App\Models\EmsAmbulance;
use App\Services\Simhub\SimHubClient;

/**
 * 车辆里程与工时（G-04，主系统调用模拟器接口文档 §5.5）。
 *
 * 透传模拟器当日值，不入库（模拟器单日值不具备历史统计意义）。
 */
class SimHubMileageQueryService
{
    public function __construct(
        private readonly SimHubClient $client,
        private readonly SimHubVehicleContextResolver $vehicles,
    ) {}

    /**
     * @return array{mileage: mixed, engineHours: mixed, statDate: mixed}
     */
    public function get(string $vehicleId): array
    {
        /** @var EmsAmbulance $vehicle */
        $vehicle = $this->vehicles->vehicle($vehicleId);

        $data = $this->client->mileage(
            $vehicle->vehicle_code,
            $this->vehicles->deviceCode($vehicle),
        );

        return [
            'mileage' => $data['mileage'] ?? null,
            'engineHours' => $data['engineHours'] ?? null,
            'statDate' => $data['statDate'] ?? null,
        ];
    }
}
