<?php

namespace Tests\Feature\Simhub;

use App\Models\EmsAmbulance;
use App\Models\VehicleDevice;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 终端台账同步（模拟器 C-04，主系统调用模拟器接口文档 §5.12）。
 *
 * 重点覆盖：
 * - 落 ems_vehicle_device：device_type=TERMINAL、online=true、ext_source=SIMHUB、
 *   ext_id=deviceCode（§5.12）；
 * - firmware/simNo/installDate 本地无列不入库（§5.12）；
 * - 归属解析：C-04 无 vehicleCode、库 ambulance_id NOT NULL + FK——按文档示例
 *   编码约定 TERM-{vehicleCode} 解析；解析不到跳过留痕（假设 A10 修订）；
 * - 既有行 ambulance_id 不覆盖；幂等键 device_code（§6），与摄像头条目共存。
 */
class SimhubTerminalDeviceSyncTest extends SimhubTestCase
{
    private function service(): \App\Services\Vehicle\TerminalDeviceSyncService
    {
        return app(\App\Services\Vehicle\TerminalDeviceSyncService::class);
    }

    private function fakeTerminals(): void
    {
        $tokenBody = $this->tokenResponse();
        Http::fake(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 0, 'data' => [
                'list' => [
                    ['deviceCode' => 'TERM-120-01', 'model' => '福特全顺 V348', 'firmware' => 'V2.3.1', 'simNo' => '898601000001000000', 'installDate' => '2024-06-01'],
                    ['deviceCode' => 'TERM-120-02', 'model' => '依维柯欧胜', 'firmware' => 'V2.3.1', 'simNo' => '898601000001000001', 'installDate' => '2024-06-01'],
                    ['deviceCode' => 'TERM-999-99', 'model' => '归属不明的车', 'firmware' => 'V2.3.1', 'simNo' => '898601000001000002', 'installDate' => '2024-06-01'],
                ],
                'total' => 3, 'page' => 1, 'pageSize' => 50,
            ]]);
        });
    }

    public function test_同步终端台账并按编码约定解析归属(): void
    {
        config(['services.simhub.retry_max' => 0]);
        $this->fakeTerminals();

        // TERM-120-01 → 车辆 120-01（setUp firstOrCreate）；
        // TERM-120-02 → 共享库已回补 120-02，同样解析成功；
        // TERM-999-99 → 无对应车辆 → skipped
        $result = $this->service()->syncAll();

        $this->assertSame(2, $result['devices']);
        $this->assertSame(['TERM-999-99'], $result['skipped']);

        $term = VehicleDevice::query()->where('device_code', 'TERM-120-01')->firstOrFail();
        $this->assertSame('TERMINAL', $term->device_type);
        $this->assertTrue($term->online);
        $this->assertSame('福特全顺 V348', $term->name);
        $this->assertSame('SIMHUB', $term->ext_source);
        $this->assertSame('TERM-120-01', $term->ext_id);
        $this->assertNotNull($term->synced_at);
        $this->assertSame($this->vehicleId, $term->ambulance_id); // TERM-{vehicleCode} 解析（假设 A10 修订）
        $term2 = VehicleDevice::query()->where('device_code', 'TERM-120-02')->firstOrFail();
        $this->assertSame(
            EmsAmbulance::query()->where('vehicle_code', '120-02')->value('id'),
            $term2->ambulance_id,
        );
        $this->assertNull(VehicleDevice::query()->where('device_code', 'TERM-999-99')->first()); // 不落无归属行
    }

    public function test_既有归属关联不被覆盖(): void
    {
        config(['services.simhub.retry_max' => 0]);
        // 预置设备行：车辆台账同步（§5.2）已建立 ambulance_id 关联。
        // 共享库可能已有真机回归提交的 TERM-120-01，firstOrCreate 复用；未命中时
        // 事务内置为未在线状态（结束回滚），用于验证同步后翻转为在线。
        $device = VehicleDevice::query()->firstOrCreate(
            ['device_code' => 'TERM-120-01'],
            [
                'ambulance_id' => $this->vehicleId,
                'device_type' => 'TERMINAL',
                'online' => false,
            ],
        );
        if (! $device->wasRecentlyCreated) {
            $device->forceFill(['ambulance_id' => $this->vehicleId, 'online' => false])->save();
        }

        $this->fakeTerminals();
        $this->service()->syncAll();

        $term = VehicleDevice::query()->where('device_code', 'TERM-120-01')->firstOrFail();
        $this->assertSame($this->vehicleId, $term->ambulance_id); // 保留既有关联（假设 A10 修订）
        $this->assertTrue($term->online);
    }

    public function test_重复同步幂等且与摄像头条目共存(): void
    {
        config(['services.simhub.retry_max' => 0]);
        // 摄像头条目（VehicleCameraSyncService 落 CAMERA）与终端按 device_code 共存；
        // 共享库可能已有真机回归提交的同编码行，firstOrCreate 复用（事务回滚不留痕）
        VehicleDevice::query()->firstOrCreate(
            ['device_code' => 'CAM-120-01-1'],
            [
                'ambulance_id' => $this->vehicleId,
                'device_type' => 'CAMERA',
            ],
        );

        $this->fakeTerminals();
        $this->service()->syncAll();
        $this->service()->syncAll();

        // 远程测试库为共享库（真机回归已提交多台 CAMERA 行），按 device_code 断言共存：
        // 终端与摄像头各自一条、互不覆盖，且都归属本车
        $terminal = VehicleDevice::query()
            ->where('device_code', 'TERM-120-01')
            ->where('ambulance_id', $this->vehicleId)
            ->first();
        $this->assertNotNull($terminal);
        $this->assertSame('TERMINAL', $terminal->device_type);
        $camera = VehicleDevice::query()
            ->where('device_code', 'CAM-120-01-1')
            ->where('ambulance_id', $this->vehicleId)
            ->first();
        $this->assertNotNull($camera);
        $this->assertSame('CAMERA', $camera->device_type);
        $this->assertSame(1, VehicleDevice::query()
            ->where('device_code', 'TERM-120-01')
            ->count()); // 终端同步幂等：重复同步不产生第二行
    }
}
