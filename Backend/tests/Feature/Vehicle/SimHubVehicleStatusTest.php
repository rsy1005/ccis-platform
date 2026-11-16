<?php

namespace Tests\Feature\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\OrgOrganization;
use App\Models\User;
use App\Models\VehicleDevice;
use App\Services\Simhub\SimHubClient;
use App\Services\Simhub\SimHubTokenProvider;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

/**
 * 车辆状态（G-03 GET /internal/v1/vehicles/{code}/status，接口文档 §5.3）测试。
 *
 * 覆盖对外接口 GET /api/v1/vehicles/{id}/status 的三态透传、字段缺失补 null，
 * 以及 SimHubClient::vehicleStatus() 的透传；全程 Http::fake，落库走事务回滚。
 */
class SimHubVehicleStatusTest extends TestCase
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

    protected function tearDown(): void
    {
        parent::tearDown();
        Mockery::close();
    }

    private function createVehicle(): EmsAmbulance
    {
        static $sequence = 0;
        $sequence++;

        $org = OrgOrganization::create([
            'org_code' => 'ORG-ST-'.$sequence,
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);

        return EmsAmbulance::create([
            'vehicle_code' => 'VEH-ST'.$sequence,
            'plate_no' => '川A'.(6000 + $sequence).'急救',
            'org_id' => $org->id,
            'vehicle_type' => '监护型',
            'status' => 'STANDBY',
            'online' => true,
        ]);
    }

    private function createTerminalDevice(EmsAmbulance $vehicle, string $deviceCode): void
    {
        VehicleDevice::create([
            'ambulance_id' => $vehicle->id,
            'device_code' => $deviceCode,
            'device_type' => 'TERMINAL',
            'name' => '车载终端',
            'online' => true,
        ]);
    }

    // ---------------- SimHubClient::vehicleStatus() ----------------

    public function test_client车辆状态透传(): void
    {
        Http::fake([
            '*/internal/v1/vehicles/VEH-1/status' => Http::response([
                'code' => 0,
                'data' => ['accStatus' => 'ON', 'doorStatus' => 'OPEN', 'powerStatus' => 'MAIN'],
            ], 200),
        ]);

        $provider = Mockery::mock(SimHubTokenProvider::class);
        $provider->shouldReceive('token')->andReturn('tk-test');

        $result = (new SimHubClient($provider))->vehicleStatus('VEH-1', 'TERM-1');

        $this->assertSame(['accStatus' => 'ON', 'doorStatus' => 'OPEN', 'powerStatus' => 'MAIN'], $result);
    }

    // ---------------- 对外接口 GET /vehicles/{id}/status ----------------

    public function test_车辆状态接口返回三态(): void
    {
        $vehicle = $this->createVehicle();
        $this->createTerminalDevice($vehicle, 'TERM-ST-1');

        Http::fake([
            '*/internal/v1/terminal/token' => Http::response([
                'code' => 0,
                'data' => ['token' => 'tk-a', 'expiresIn' => 7200],
            ], 200),
            '*/internal/v1/vehicles/'.$vehicle->vehicle_code.'/status' => Http::response([
                'code' => 0,
                'data' => ['accStatus' => 'ON', 'doorStatus' => 'OPEN', 'powerStatus' => 'MAIN'],
            ], 200),
        ]);

        $this->getJson(self::ENDPOINT."/{$vehicle->id}/status")
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.accStatus', 'ON')
            ->assertJsonPath('data.doorStatus', 'OPEN')
            ->assertJsonPath('data.powerStatus', 'MAIN');
    }

    public function test_车辆状态字段缺失补null(): void
    {
        $vehicle = $this->createVehicle();
        $this->createTerminalDevice($vehicle, 'TERM-ST-2');

        Http::fake([
            '*/internal/v1/terminal/token' => Http::response([
                'code' => 0,
                'data' => ['token' => 'tk-a', 'expiresIn' => 7200],
            ], 200),
            '*/internal/v1/vehicles/'.$vehicle->vehicle_code.'/status' => Http::response([
                'code' => 0,
                'data' => ['accStatus' => 'ON'],
            ], 200),
        ]);

        $this->getJson(self::ENDPOINT."/{$vehicle->id}/status")
            ->assertOk()
            ->assertJsonPath('data.accStatus', 'ON')
            ->assertJsonPath('data.doorStatus', null)
            ->assertJsonPath('data.powerStatus', null);
    }

    public function test_车辆不存在返回404(): void
    {
        $this->getJson(self::ENDPOINT.'/999999/status')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }
}