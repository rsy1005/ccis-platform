<?php

namespace App\Services\Vehicle;

use App\Enums\SyncStatus;
use App\Models\EmsAmbulance;
use App\Models\VehicleDevice;
use App\Services\Integration\Simhub\SimhubException;
use App\Services\Integration\Simhub\SimhubVehicleClient;
use Illuminate\Support\Facades\Log;

/**
 * 终端台账同步（主系统调用模拟器接口文档 §5.12，模拟器接口 C-04）。
 *
 * 定时同步（§1.3 建议频率 1 小时）。
 *
 * 文档依据：
 * - 落 ems_vehicle_device：device_type=TERMINAL、online=true、ext_source=SIMHUB、
 *   ext_id=deviceCode（§5.12）；
 * - firmware / simNo / installDate 本地无列，只用于详情页展示，不入库（§5.12）；
 * - 用于「车载设备查询」（4.5.6）补齐终端条目——否则只有摄像头、没有终端，
 *   设备列表会缺一项（§5.12）；
 * - 幂等键 device_code（§6 表级映射）。
 *
 * 假设 A10（修订）：C-04 响应无 vehicleCode，而真实库 ems_vehicle_device.ambulance_id
 * 为 NOT NULL + 外键（只读探查确认），无法落无归属行——归属按文档A/文档B 示例的
 * 终端编码约定 TERM-{vehicleCode} 解析（如 TERM-120-01 → 车辆 120-01）；
 * 解析不到对应车辆则跳过留痕。既有行的 ambulance_id 不覆盖。
 * 摄像头条目由 VehicleCameraSyncService 落 CAMERA，两者以 device_code 幂等共存。
 */
final class TerminalDeviceSyncService
{
    public function __construct(private readonly SimhubVehicleClient $client) {}

    /**
     * 全量同步终端台账。
     *
     * @return array{devices: int, skipped: list<string>}
     */
    public function syncAll(): array
    {
        $devices = $this->client->terminalDevices();
        $count = 0;
        $skipped = [];

        foreach ($devices as $device) {
            $deviceCode = (string) ($device['deviceCode'] ?? '');

            if ($deviceCode === '') {
                continue; // 缺幂等键的残缺报文跳过
            }

            $deviceRow = VehicleDevice::query()->firstOrNew(['device_code' => $deviceCode]);

            if (! $deviceRow->exists) {
                $vehicleCode = $this->parseVehicleCode($deviceCode);
                $ambulanceId = $vehicleCode !== null
                    ? EmsAmbulance::query()->where('vehicle_code', $vehicleCode)->value('id')
                    : null;

                if ($ambulanceId === null) {
                    // 归属解析不到：跳过留痕，不落无归属行（ambulance_id NOT NULL + FK）
                    $skipped[] = $deviceCode;
                    Log::channel('exception')->warning('终端台账归属解析失败，跳过落库', [
                        'device_code' => $deviceCode,
                    ]);
                    continue;
                }

                $deviceRow->ambulance_id = $ambulanceId;
            }
            // 既有行的 ambulance_id 不覆盖（假设 A10 修订）

            $deviceRow->device_type = 'TERMINAL';
            $deviceRow->name = (string) ($device['model'] ?? '');
            $deviceRow->online = true;
            $deviceRow->ext_source = 'SIMHUB';
            $deviceRow->ext_id = $deviceCode;
            $deviceRow->synced_at = now();
            $deviceRow->sync_status = SyncStatus::OK->value;
            $deviceRow->save();

            $count++;
        }

        return ['devices' => $count, 'skipped' => $skipped];
    }

    /**
     * 按文档示例编码约定从终端 deviceCode 解析车辆编码：TERM-120-01 → 120-01。
     */
    private function parseVehicleCode(string $deviceCode): ?string
    {
        if (! str_starts_with($deviceCode, 'TERM-')) {
            return null;
        }

        $vehicleCode = substr($deviceCode, strlen('TERM-'));

        return $vehicleCode !== '' ? $vehicleCode : null;
    }

    /**
     * 手工触发入口（供调度包装与排查用）：失败统一日志，不抛出。
     */
    public function syncAllSafe(): void
    {
        try {
            $this->syncAll();
        } catch (SimhubException $e) {
            Log::channel('exception')->error('终端台账同步失败', [
                'simhub_code' => $e->simhubCode,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
