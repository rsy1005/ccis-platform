<?php

namespace Tests\Feature\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\VehicleDevice;
use App\Services\Simhub\SimHubClient;
use App\Services\Simhub\SimHubTokenProvider;
use App\Services\Vehicle\SimHubVehicleSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

/**
 * 车辆台账（GET /internal/v1/vehicles，接口文档 §5.2）测试。
 *
 * 分两块：
 *  - SimHubClient::vehicles() 分页参数夹紧 / 结构解析 / 401 重换一次（Http::fake，不碰库）；
 *  - SimHubVehicleSyncService 落库（DatabaseTransactions 事务回滚：只写不 commit、不删已有数据、不动表结构）。
 */
class SimHubVehicleLedgerTest extends TestCase
{
    use DatabaseTransactions;

    private const BASE_URL = 'http://simhub.test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['simhub.base_url' => self::BASE_URL]);
        config(['simhub.sync_device_code' => 'TERM-SYNC-01']);
        config(['simhub.retry_attempts' => 1]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Mockery::close();
    }

    private function clientWithToken(string $token = 'tk-test'): SimHubClient
    {
        $provider = Mockery::mock(SimHubTokenProvider::class);
        $provider->shouldReceive('token')->andReturn($token);

        return new SimHubClient($provider);
    }

    // ---------------- SimHubClient::vehicles() ----------------

    public function test_台账分页页码与每页数夹紧(): void
    {
        Http::fake([
            '*/internal/v1/vehicles*' => Http::response([
                'code' => 0,
                'data' => ['list' => [], 'total' => 0, 'page' => 1, 'pageSize' => 200],
            ], 200),
        ]);

        $this->clientWithToken()->vehicles(0, 500, 'TERM-1');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'page=1')
                && str_contains($request->url(), 'pageSize=200');
        });
    }

    public function test_台账返回结构解析(): void
    {
        Http::fake([
            '*/internal/v1/vehicles*' => Http::response([
                'code' => 0,
                'data' => [
                    'list' => [
                        ['vehicleCode' => 'V1', 'plateNo' => '川A1', 'model' => 'M1'],
                        ['vehicleCode' => 'V2', 'plateNo' => '川A2', 'model' => 'M2'],
                    ],
                    'total' => 2,
                    'page' => 1,
                    'pageSize' => 200,
                ],
            ], 200),
        ]);

        $result = $this->clientWithToken()->vehicles(1, 200, 'TERM-1');

        $this->assertSame(2, $result['total']);
        $this->assertCount(2, $result['list']);
        $this->assertSame('V1', $result['list'][0]['vehicleCode']);
        $this->assertSame(1, $result['page']);
        $this->assertSame(200, $result['pageSize']);
    }

    public function test_台账数据为空返回空结构(): void
    {
        Http::fake([
            '*/internal/v1/vehicles*' => Http::response(['code' => 0, 'data' => null], 200),
        ]);

        $result = $this->clientWithToken()->vehicles(2, 50, 'TERM-1');

        $this->assertSame(['list' => [], 'total' => 0, 'page' => 2, 'pageSize' => 50], $result);
    }

    public function test_台账401自动换令牌重试一次(): void
    {
        Http::fake([
            '*/internal/v1/vehicles*' => Http::sequence()
                ->push(['code' => 401], 401)
                ->push(['code' => 0, 'data' => ['list' => [], 'total' => 0, 'page' => 1, 'pageSize' => 200]], 200),
        ]);

        $provider = Mockery::mock(SimHubTokenProvider::class);
        $provider->shouldReceive('token')->twice()->andReturn('tk-1', 'tk-2');
        $provider->shouldReceive('forget')->once();

        $result = (new SimHubClient($provider))->vehicles(1, 200, 'TERM-1');

        $this->assertSame(0, $result['total']);
    }

    // ---------------- SimHubVehicleSyncService ----------------

    /**
     * 按页返回台账数据的 SimHubClient 替身；第 $page 页取 $pages[$page-1]。
     */
    private function fakeClient(array $pages): SimHubClient
    {
        return new class($pages) extends SimHubClient {
            private array $pages;

            public function __construct(array $pages)
            {
                $this->pages = $pages;
            }

            public function vehicles(int $page, int $pageSize, string $deviceCode): array
            {
                return $this->pages[$page - 1] ?? [
                    'list' => [],
                    'total' => 0,
                    'page' => $page,
                    'pageSize' => $pageSize,
                ];
            }
        };
    }

    public function test_同步单页落库两辆车(): void
    {
        $service = new SimHubVehicleSyncService($this->fakeClient([
            [
                'list' => [
                    ['vehicleCode' => 'TEST-LEDGER-1', 'plateNo' => '川AT1', 'model' => 'M1'],
                    ['vehicleCode' => 'TEST-LEDGER-2', 'plateNo' => '川AT2', 'model' => 'M2'],
                ],
                'total' => 2,
                'page' => 1,
                'pageSize' => 200,
            ],
        ]));

        $stats = $service->sync();

        $this->assertSame(2, $stats['total']);
        $this->assertSame(2, $stats['created']);
        $this->assertSame(0, $stats['updated']);
        $this->assertSame(0, $stats['failed']);

        $vehicle = EmsAmbulance::query()->where('vehicle_code', 'TEST-LEDGER-1')->first();
        $this->assertNotNull($vehicle);
        $this->assertSame('川AT1', $vehicle->plate_no);
        $this->assertSame('M1', $vehicle->model);
        $this->assertSame('SIMHUB', $vehicle->ext_source);
        $this->assertSame('TEST-LEDGER-1', $vehicle->ext_id);
        $this->assertSame('OK', $vehicle->sync_status);
        $this->assertNotNull($vehicle->synced_at);
        // 模拟器 status 固定 IDLE，不得写入本地
        $this->assertNotSame('IDLE', $vehicle->status);
    }

    public function test_多页按total翻页(): void
    {
        $service = new SimHubVehicleSyncService($this->fakeClient([
            [
                'list' => [
                    ['vehicleCode' => 'TEST-LEDGER-P1', 'plateNo' => '川AP1', 'model' => 'M1'],
                    ['vehicleCode' => 'TEST-LEDGER-P2', 'plateNo' => '川AP2', 'model' => 'M2'],
                ],
                'total' => 3,
                'page' => 1,
                'pageSize' => 200,
            ],
            [
                'list' => [
                    ['vehicleCode' => 'TEST-LEDGER-P3', 'plateNo' => '川AP3', 'model' => 'M3'],
                ],
                'total' => 3,
                'page' => 2,
                'pageSize' => 200,
            ],
        ]));

        $stats = $service->sync();

        $this->assertSame(3, $stats['total']);
        $this->assertSame(3, $stats['created']);
        $this->assertSame(3, EmsAmbulance::query()
            ->whereIn('vehicle_code', ['TEST-LEDGER-P1', 'TEST-LEDGER-P2', 'TEST-LEDGER-P3'])
            ->count());
    }

    public function test_台账device_code关联终端设备(): void
    {
        $service = new SimHubVehicleSyncService($this->fakeClient([
            [
                'list' => [
                    ['vehicleCode' => 'TEST-LEDGER-DEV', 'plateNo' => '川ADEV', 'deviceCode' => 'TERM-DEV-99'],
                ],
                'total' => 1,
                'page' => 1,
                'pageSize' => 200,
            ],
        ]));

        $service->sync();

        $vehicle = EmsAmbulance::query()->where('vehicle_code', 'TEST-LEDGER-DEV')->firstOrFail();
        $device = VehicleDevice::query()
            ->where('ambulance_id', $vehicle->id)
            ->where('device_type', 'TERMINAL')
            ->first();

        $this->assertNotNull($device);
        $this->assertSame('TERM-DEV-99', $device->device_code);
    }

    public function test_同vehicle_code重复同步为更新(): void
    {
        $pages = [
            [
                'list' => [
                    ['vehicleCode' => 'TEST-LEDGER-IDEM', 'plateNo' => '川AID1', 'model' => 'M1'],
                ],
                'total' => 1,
                'page' => 1,
                'pageSize' => 200,
            ],
        ];

        $first = (new SimHubVehicleSyncService($this->fakeClient($pages)))->sync();
        $second = (new SimHubVehicleSyncService($this->fakeClient($pages)))->sync();

        $this->assertSame(1, $first['created']);
        $this->assertSame(0, $first['updated']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(1, $second['updated']);
        $this->assertSame(1, EmsAmbulance::query()->where('vehicle_code', 'TEST-LEDGER-IDEM')->count());
    }

    public function test_缺vehicle_code记为失败(): void
    {
        $service = new SimHubVehicleSyncService($this->fakeClient([
            [
                'list' => [
                    ['plateNo' => '川A-NOCODE'],
                ],
                'total' => 1,
                'page' => 1,
                'pageSize' => 200,
            ],
        ]));

        $stats = $service->sync();

        $this->assertSame(1, $stats['failed']);
        $this->assertSame(0, $stats['created']);
        $this->assertSame(0, $stats['updated']);
    }
}