<?php

namespace Tests\Feature\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\OrgOrganization;
use App\Models\User;
use App\Models\VehicleDevice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 车载设备查询（接口文档 01 §4.5.6）的语义测试。
 *
 * 重点覆盖：设备字段完整映射（streamUrl/streamExpireAt/lastOnlineAt/syncStatus）、
 * 只返回目标车辆设备、空列表、车辆不存在 30001。
 */
class VehicleDeviceTest extends TestCase
{
    use DatabaseTransactions;

    private const ENDPOINT = '/api/v1/vehicles';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::query()->create([
            'login_name' => 'tester',
            'password_hash' => 'not-used-in-tests',
            'name' => '测试用户',
            'status' => 'ENABLED',
        ]), 'api');
    }

    private function createVehicle(): EmsAmbulance
    {
        static $sequence = 0;
        $org = OrgOrganization::create([
            'org_code' => 'ORG-DEV-'.(++$sequence),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);

        return EmsAmbulance::create([
            'vehicle_code' => 'VEH-D'.$sequence,
            'plate_no' => '川A'.(5000 + $sequence).'急救',
            'org_id' => $org->id,
            'vehicle_type' => '监护型',
            'status' => 'STANDBY',
            'online' => true,
        ]);
    }

    private function createDevice(int $ambulanceId, array $attributes = []): VehicleDevice
    {
        static $sequence = 0;

        return VehicleDevice::create(array_merge([
            'ambulance_id' => $ambulanceId,
            'device_code' => 'DEV-'.(++$sequence),
            'device_type' => 'MONITOR',
            'name' => '监护仪'.$sequence,
            'online' => true,
            'stream_url' => 'https://rtc.example.com/live/dev'.$sequence,
            'stream_expire_at' => '2026-11-05 10:00:00',
            'last_online_at' => '2026-11-05 09:59:00',
            'sync_status' => 'OK',
        ], $attributes));
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson(self::ENDPOINT.'/1/devices')->assertStatus(401);
    }

    public function test_车辆不存在_返回404且code为30001(): void
    {
        $this->getJson(self::ENDPOINT.'/999999/devices')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_非数字id_路由不匹配返回404(): void
    {
        $this->getJson(self::ENDPOINT.'/abc/devices')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_车辆存在但无设备_返回空列表(): void
    {
        $vehicle = $this->createVehicle();

        $this->getJson(self::ENDPOINT."/{$vehicle->id}/devices")
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.list', []);
    }

    public function test_设备字段与文档一致(): void
    {
        $vehicle = $this->createVehicle();
        $device = $this->createDevice((int) $vehicle->id, [
            'device_code' => 'CAM-777',
            'device_type' => 'CAMERA',
            'name' => '车内摄像头',
            'online' => false,
            'stream_url' => null,
            'stream_expire_at' => null,
        ]);

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/devices");

        $response->assertOk()
            ->assertJsonCount(1, 'data.list')
            ->assertJsonPath('data.list.0.id', (string) $device->id)
            ->assertJsonPath('data.list.0.deviceCode', 'CAM-777')
            ->assertJsonPath('data.list.0.deviceType', 'CAMERA')
            ->assertJsonPath('data.list.0.name', '车内摄像头')
            ->assertJsonPath('data.list.0.online', false)
            ->assertJsonPath('data.list.0.streamUrl', null)
            ->assertJsonPath('data.list.0.streamExpireAt', null)
            ->assertJsonPath('data.list.0.lastOnlineAt', '2026-11-05 09:59:00')
            ->assertJsonPath('data.list.0.syncStatus', 'OK');
    }

    public function test_只返回目标车辆的设备(): void
    {
        $vehicleA = $this->createVehicle();
        $vehicleB = $this->createVehicle();
        $this->createDevice((int) $vehicleA->id);
        $this->createDevice((int) $vehicleA->id);
        $this->createDevice((int) $vehicleB->id);

        $this->getJson(self::ENDPOINT."/{$vehicleA->id}/devices")
            ->assertOk()
            ->assertJsonCount(2, 'data.list');
    }

    public function test_设备按id升序排列(): void
    {
        $vehicle = $this->createVehicle();
        $first = $this->createDevice((int) $vehicle->id);
        $second = $this->createDevice((int) $vehicle->id);

        $this->getJson(self::ENDPOINT."/{$vehicle->id}/devices")
            ->assertOk()
            ->assertJsonPath('data.list.0.id', (string) $first->id)
            ->assertJsonPath('data.list.1.id', (string) $second->id);
    }
}
