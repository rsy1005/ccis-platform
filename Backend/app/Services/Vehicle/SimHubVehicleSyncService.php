<?php

namespace App\Services\Vehicle;

use App\Enums\Ems\SyncStatus;
use App\Models\EmsAmbulance;
use App\Models\VehicleDevice;
use App\Services\Simhub\SimHubClient;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SimHub 车辆台账全量同步（GET /internal/v1/vehicles，接口文档 §5.2）。
 *
 * 按 vehicle_code 幂等 upsert ems_ambulance（ext_id 同存 vehicleCode）；
 * deviceCode 关联 ems_vehicle_device（device_type=TERMINAL）；模拟器 status
 * 固定 IDLE，不写 ems_ambulance.status；name / firmware / simNo / installDate
 * 本地无列，丢弃；vehicle_type 本地维护，不用 name 猜。
 */
class SimHubVehicleSyncService
{
    private const PAGE_SIZE = 200;

    public function __construct(
        private readonly SimHubClient $client,
    ) {}

    /**
     * @return array{total: int, created: int, updated: int, failed: int}
     */
    public function sync(): array
    {
        $deviceCode = $this->deviceCode();

        $page = 1;
        $accumulated = 0;
        $total = 0;
        $created = 0;
        $updated = 0;
        $failed = 0;

        do {
            $data = $this->client->vehicles($page, self::PAGE_SIZE, $deviceCode);
            $total = $data['total'];

            foreach ($data['list'] as $item) {
                $result = $this->upsert($item);

                if ($result['created']) {
                    $created++;
                } elseif ($result['updated']) {
                    $updated++;
                } else {
                    $failed++;
                }
            }

            $accumulated += count($data['list']);
            $page++;
        } while ($accumulated < $total && $data['list'] !== []);

        return [
            'total' => $total,
            'created' => $created,
            'updated' => $updated,
            'failed' => $failed,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{created: bool, updated: bool}
     */
    private function upsert(array $item): array
    {
        $vehicleCode = trim((string) ($item['vehicleCode'] ?? ''));

        if ($vehicleCode === '') {
            Log::channel('business')->warning('车辆台账缺少 vehicleCode，跳过', ['item' => $item]);

            return ['created' => false, 'updated' => false];
        }

        $attributes = [
            'ext_source' => 'SIMHUB',
            'ext_id' => $vehicleCode,
            'synced_at' => now(),
            'sync_status' => SyncStatus::OK->value,
        ];

        if (($item['plateNo'] ?? null) !== null) {
            $attributes['plate_no'] = (string) $item['plateNo'];
        }

        if (($item['model'] ?? null) !== null) {
            $attributes['model'] = (string) $item['model'];
        }

        try {
            $vehicle = EmsAmbulance::query()->updateOrCreate(
                ['vehicle_code' => $vehicleCode],
                $attributes,
            );

            $this->ensureTerminalDevice($vehicle, (string) ($item['deviceCode'] ?? ''));

            return $vehicle->wasRecentlyCreated
                ? ['created' => true, 'updated' => false]
                : ['created' => false, 'updated' => true];
        } catch (Throwable $e) {
            Log::channel('exception')->error('车辆台账同步失败', [
                'vehicle_code' => $vehicleCode,
                'message' => $e->getMessage(),
            ]);

            return ['created' => false, 'updated' => false];
        }
    }

    /**
     * 台账 deviceCode 关联 ems_vehicle_device（device_type=TERMINAL），
     * 供 T-01 换 token 时按车取终端编号；设备写入失败不影响台账主记录。
     */
    private function ensureTerminalDevice(EmsAmbulance $vehicle, string $deviceCode): void
    {
        if ($deviceCode === '') {
            return;
        }

        try {
            VehicleDevice::query()->updateOrCreate(
                ['ambulance_id' => $vehicle->id, 'device_type' => 'TERMINAL'],
                ['device_code' => $deviceCode, 'sync_status' => SyncStatus::OK->value],
            );
        } catch (Throwable $e) {
            Log::channel('exception')->warning('车辆终端设备同步失败', [
                'vehicle_id' => (string) $vehicle->id,
                'device_code' => $deviceCode,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 台账是全局列表，deviceCode 仅用于换 token；未配置时用模拟器示例编号。
     */
    private function deviceCode(): string
    {
        $deviceCode = trim((string) config('simhub.sync_device_code', ''));

        return $deviceCode !== '' ? $deviceCode : 'TERM-120-01';
    }
}