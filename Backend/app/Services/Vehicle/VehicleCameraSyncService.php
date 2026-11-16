<?php

namespace App\Services\Vehicle;

use App\Enums\SyncStatus;
use App\Models\EmsAmbulance;
use App\Models\VehicleDevice;
use App\Services\Integration\Simhub\SimhubException;
use App\Services\Integration\Simhub\SimhubVehicleClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 车载摄像头台账同步（主系统调用模拟器接口文档 §5.8，模拟器接口 V-01）。
 *
 * 定时同步（§1.3 建议频率 5 分钟；§8.1 将其并入 SyncSimhubVehicleJob 15 分钟——
 * 两处口径不一致，本实现按 §1.3 的 5 分钟落调度，合并与否待编排层定夺）。
 *
 * 文档依据：
 * - vehicleCode 不传返回全部车辆摄像头，同步时按车逐个拉（§5.8）；
 * - deviceType 归一：CAMERA_PTZ / CAMERA_IP 都归 CAMERA（§5.8）；
 *   注意本地 DeviceType 枚举无 GPS/TERMINAL，本表 device_type 为字符串列，
 *   按文档B §5.8 的「本地枚举」口径落 CAMERA（假设 A5）；
 * - installPosition / resolution 本地无列，不入库，展示由前端从接口直取（§5.8）；
 * - 幂等键 device_code（§6 表级映射）。
 */
final class VehicleCameraSyncService
{
    /** 文档B §5.8：摄像头原始类型 → 本地归一值。 */
    private const TYPE_MAP = [
        'CAMERA_PTZ' => 'CAMERA',
        'CAMERA_IP' => 'CAMERA',
    ];

    public function __construct(private readonly SimhubVehicleClient $client) {}

    /**
     * 全量同步车辆摄像头。
     *
     * @param list<int>|null $vehicleIds 指定车辆 id（测试/手工触发用）；null 同步全部车辆
     * @return array{vehicles: int, devices: int, failed: list<string>}
     */
    public function syncAll(?array $vehicleIds = null): array
    {
        $vehicles = EmsAmbulance::query()
            ->when($vehicleIds !== null, fn ($q) => $q->whereIn('id', $vehicleIds))
            ->orderBy('id')
            ->get(['id', 'vehicle_code']);
        $deviceCount = 0;
        $failed = [];

        foreach ($vehicles as $vehicle) {
            try {
                $deviceCount += $this->syncVehicle((string) $vehicle->vehicle_code);
            } catch (SimhubException $e) {
                // 降级（§7.2）：单车失败标 FAIL，其余车辆继续；不影响县域核心救治
                Log::channel('exception')->error('摄像头台账同步失败', [
                    'vehicle_code' => $vehicle->vehicle_code,
                    'simhub_code' => $e->simhubCode,
                    'message' => $e->getMessage(),
                ]);
                $failed[] = (string) $vehicle->vehicle_code;
            }
        }

        return ['vehicles' => $vehicles->count(), 'devices' => $deviceCount, 'failed' => $failed];
    }

    /**
     * 按车同步摄像头，幂等键 device_code（§6）。
     */
    private function syncVehicle(string $vehicleCode): int
    {
        $ambulanceId = EmsAmbulance::query()->where('vehicle_code', $vehicleCode)->value('id');
        $cameras = $this->client->cameras($vehicleCode);
        $count = 0;

        foreach ($cameras as $camera) {
            $deviceCode = (string) ($camera['deviceCode'] ?? '');

            if ($deviceCode === '') {
                continue; // 缺幂等键的残缺报文跳过
            }

            $lastOnlineRaw = (string) ($camera['lastOnlineAt'] ?? '');
            $lastOnlineAt = $lastOnlineRaw !== ''
                ? (Carbon::createFromFormat('Y-m-d H:i:s', $lastOnlineRaw, 'Asia/Shanghai') ?: Carbon::parse($lastOnlineRaw, 'Asia/Shanghai'))
                : null;

            VehicleDevice::query()->updateOrCreate(
                ['device_code' => $deviceCode],
                [
                    'ambulance_id' => $ambulanceId,
                    'device_type' => self::TYPE_MAP[(string) ($camera['deviceType'] ?? '')] ?? 'CAMERA',
                    'online' => (bool) ($camera['online'] ?? false),
                    'last_online_at' => $lastOnlineAt,
                    'ext_source' => 'SIMHUB',
                    'ext_id' => $deviceCode,
                    'synced_at' => now(),
                    'sync_status' => SyncStatus::OK->value,
                ],
            );

            $count++;
        }

        return $count;
    }
}
