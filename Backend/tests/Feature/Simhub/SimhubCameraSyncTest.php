<?php

namespace Tests\Feature\Simhub;

use App\Models\VehicleDevice;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 摄像头台账同步（模拟器 V-01，主系统调用模拟器接口文档 §5.8）。
 *
 * 重点覆盖：
 * - deviceType 归一 CAMERA_PTZ/CAMERA_IP → CAMERA（§5.8）；
 * - installPosition/resolution 本地无列不入库（§5.8）；
 * - 幂等键 device_code（§6），重复同步不产生重复设备；
 * - 单车失败其余继续（§7.2 降级）。
 */
class SimhubCameraSyncTest extends SimhubTestCase
{
    private function service(): \App\Services\Vehicle\VehicleCameraSyncService
    {
        return app(\App\Services\Vehicle\VehicleCameraSyncService::class);
    }

    private function fakeCameras(mixed $body, int $status = 200): void
    {
        $tokenBody = $this->tokenResponse();
        Http::fake(function (Request $request) use ($tokenBody, $body, $status) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response($body, $status);
        });
    }

    private function cameraPayload(): array
    {
        // 真实报文形态（2026-11-06 联调取证）：data 为文档A §3.5 统一分页对象
        return ['code' => 0, 'data' => [
            'list' => [
                ['deviceCode' => 'CAM-120-01-1', 'deviceType' => 'CAMERA_PTZ', 'installPosition' => '医疗舱顶部', 'resolution' => '1080P', 'online' => true, 'lastOnlineAt' => '2026-11-05 08:00:00'],
                ['deviceCode' => 'CAM-120-01-2', 'deviceType' => 'CAMERA_IP', 'installPosition' => '车尾', 'resolution' => '720P', 'online' => false, 'lastOnlineAt' => null],
            ],
            'total' => 2, 'page' => 1, 'pageSize' => 20,
        ]];
    }

    public function test_同步摄像头并归一类型(): void
    {
        config(['services.simhub.retry_max' => 0]);
        $this->fakeCameras($this->cameraPayload());

        // 远程测试库为共享库（存在其他团队的存量车辆），同步范围限定本车
        $result = $this->service()->syncAll([$this->vehicleId]);

        $this->assertSame(1, $result['vehicles']);
        $this->assertSame(2, $result['devices']);
        $this->assertSame([], $result['failed']);

        $ptz = VehicleDevice::query()->where('device_code', 'CAM-120-01-1')->firstOrFail();
        $this->assertSame('CAMERA', $ptz->device_type);        // CAMERA_PTZ → CAMERA（§5.8）
        $this->assertTrue($ptz->online);
        $this->assertSame('2026-11-05 08:00:00', $ptz->last_online_at->format('Y-m-d H:i:s'));
        $this->assertSame('SIMHUB', $ptz->ext_source);
        $this->assertSame('CAM-120-01-1', $ptz->ext_id);
        $this->assertSame($this->vehicleId, $ptz->ambulance_id);

        $ip = VehicleDevice::query()->where('device_code', 'CAM-120-01-2')->firstOrFail();
        $this->assertSame('CAMERA', $ip->device_type);         // CAMERA_IP → CAMERA（§5.8）
        $this->assertFalse($ip->online);
    }

    public function test_重复同步幂等不产生重复设备(): void
    {
        config(['services.simhub.retry_max' => 0]);
        $this->fakeCameras($this->cameraPayload());

        $this->service()->syncAll([$this->vehicleId]);
        $this->service()->syncAll([$this->vehicleId]);

        // 幂等键 device_code（§6）：两次同步本车的两路摄像头仍各只有一条
        // 共享测试库可能有其他团队的存量设备，按本用例的 device_code 精确计数
        $this->assertSame(2, VehicleDevice::query()
            ->whereIn('device_code', ['CAM-120-01-1', 'CAM-120-01-2'])
            ->where('ambulance_id', $this->vehicleId)
            ->count());
    }

    public function test_单车失败记录failed其余继续(): void
    {
        config(['services.simhub.retry_max' => 0]);
        // 摄像头接口 500：该车标 FAIL，不抛出（§7.2 降级）
        $this->fakeCameras(['code' => 500, 'message' => '服务内部错误'], 500);

        $result = $this->service()->syncAll([$this->vehicleId]);

        $this->assertSame([$this->vehicleCode], $result['failed']);
        $this->assertSame(0, $result['devices']);
    }
}
