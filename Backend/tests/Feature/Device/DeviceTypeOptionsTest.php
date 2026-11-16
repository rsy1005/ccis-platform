<?php

namespace Tests\Feature\Device;

use App\Enums\DeviceType;
use App\Models\DevDevice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/devices/type-options（接口文档 02 §4.4.3）。
 */
class DeviceTypeOptionsTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/devices/type-options';

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson(self::URI);

        $response->assertStatus(401);
        $response->assertJsonPath('code', 20001);
    }

    public function test_returns_all_enum_types_with_counts(): void
    {
        DevDevice::factory()->count(2)->create(['device_type' => 'MONITOR']);
        DevDevice::factory()->create(['device_type' => 'CAMERA']);
        $deleted = DevDevice::factory()->create(['device_type' => 'CAMERA']);
        $deleted->delete();

        $response = $this->getJson(self::URI, $this->authHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('code', 0);
        $this->assertSame(3, $response->json('data.total'));

        $options = collect($response->json('data.options'));
        // 返回全部枚举类型（含 count=0），顺序与枚举定义一致
        $this->assertSame(DeviceType::values(), $options->pluck('value')->all());
        $this->assertSame(2, (int) $options->firstWhere('value', 'MONITOR')['count']);
        // 软删除不计入统计
        $this->assertSame(1, (int) $options->firstWhere('value', 'CAMERA')['count']);
        $this->assertSame(0, (int) $options->firstWhere('value', 'VENTILATOR')['count']);
        // name 为中文展示文案
        $this->assertSame('监护仪', $options->firstWhere('value', 'MONITOR')['name']);
    }

    public function test_empty_devices_return_zero_counts(): void
    {
        $response = $this->getJson(self::URI, $this->authHeaders());

        $response->assertStatus(200);
        $this->assertSame(0, $response->json('data.total'));
        $this->assertCount(count(DeviceType::cases()), $response->json('data.options'));
    }
}
