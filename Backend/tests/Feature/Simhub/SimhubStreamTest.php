<?php

namespace Tests\Feature\Simhub;

use App\Models\VehicleDevice;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 实时取流（模拟器 V-02，主系统调用模拟器接口文档 §5.9）。
 *
 * 网关路径对齐文档 §1.3：GET /internal/v1/videos/stream?deviceCode=（X-Service-Token）。
 * 重点覆盖：
 * - streamUrl 与 streamExpireAt 成对返回（§5.9 硬约束）；
 * - 地址不落库（§5.9：不把时效地址写进 ems_vehicle_device.stream_url）；
 * - deviceCode 必填。
 */
class SimhubStreamTest extends SimhubTestCase
{
    private const ENDPOINT = '/internal/v1/videos/stream';

    private function fakeStream(): void
    {
        $tokenBody = $this->tokenResponse();
        Http::fake(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 0, 'data' => [
                'deviceCode' => 'CAM-120-01-1',
                'protocol' => 'HLS',
                'streamUrl' => 'http://media.example.com/live/CAM-120-01-1.m3u8?token=abc',
                'streamExpireAt' => '2026-11-05 08:10:00',
                'bitrate' => 2048,
                'frameRate' => 25,
                'networkType' => '4G',
            ]]);
        });
    }

    public function test_取流返回地址与时效并成对(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeStream();

        $response = $this->getJson(self::ENDPOINT.'?deviceCode=CAM-120-01-1');

        $response->assertOk()
            ->assertJsonPath('data.streamUrl', 'http://media.example.com/live/CAM-120-01-1.m3u8?token=abc')
            ->assertJsonPath('data.streamExpireAt', '2026-11-05 08:10:00')
            ->assertJsonPath('data.networkType', '4G');
    }

    public function test_取流地址不落库(): void
    {
        config(['services.simhub.retry_times' => 0]);
        // 共享库可能已有真机回归提交的同编码设备行（如 CAM-120-01-1），firstOrCreate 复用
        $device = VehicleDevice::query()->firstOrCreate(
            ['device_code' => 'CAM-120-01-1'],
            [
                'ambulance_id' => $this->vehicleId,
                'device_type' => 'CAMERA',
                'online' => true,
            ],
        );
        $this->fakeStream();

        $this->getJson(self::ENDPOINT.'?deviceCode=CAM-120-01-1');

        // §5.9：地址不落库——stream_url/stream_expire_at 仅属于「上报」链路（4.5.7）
        $device->refresh();
        $this->assertNull($device->stream_url);
        $this->assertNull($device->stream_expire_at);
    }

    public function test_缺deviceCode返回参数错误(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeStream();

        $response = $this->getJson(self::ENDPOINT);

        $response->assertStatus(422);
    }
}
