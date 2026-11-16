<?php

namespace Tests\Feature\Device;

use App\Models\DevDevice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/devices/{id}（接口文档 02 §4.4.2）。
 */
class DeviceDetailTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/devices';

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson(self::URI.'/1');

        $response->assertStatus(401);
        $response->assertJsonPath('code', 20001);
    }

    public function test_detail_returns_mapped_fields(): void
    {
        $device = DevDevice::factory()->create(['device_type' => 'MONITOR']);

        $response = $this->getJson(self::URI.'/'.$device->id, $this->authHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('code', 0);
        $data = $response->json('data');
        $this->assertSame((string) $device->id, $data['id']);
        $this->assertSame($device->device_code, $data['code']);
        $this->assertSame('MONITOR', $data['type']);
        // 非 CAMERA 类型不返回流地址字段
        $this->assertArrayNotHasKey('streamUrl', $data);
    }

    public function test_camera_detail_includes_stream_url(): void
    {
        $device = DevDevice::factory()->camera()->create();

        $response = $this->getJson(self::URI.'/'.$device->id, $this->authHeaders());

        $response->assertStatus(200);
        $this->assertSame($device->stream_url, $response->json('data.streamUrl'));
    }

    public function test_not_found_returns_404(): void
    {
        $response = $this->getJson(self::URI.'/999999999', $this->authHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
        $response->assertJsonPath('success', false);
    }

    public function test_soft_deleted_device_returns_404(): void
    {
        $device = DevDevice::factory()->create();
        $device->delete();

        $response = $this->getJson(self::URI.'/'.$device->id, $this->authHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }

    public function test_non_numeric_id_fails_validation(): void
    {
        $response = $this->getJson(self::URI.'/abc', $this->authHeaders());

        // whereNumber 约束先拦一道：非数字路径进不了路由，返回 404
        $response->assertStatus(404);
    }
}
