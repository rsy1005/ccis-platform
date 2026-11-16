<?php

namespace Tests\Feature\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\OrgOrganization;
use App\Models\User;
use App\Models\VehicleTrack;
use App\Services\Vehicle\SimHubTrackBackfillService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 车辆轨迹查询回放（接口文档 01 §4.5.4）的语义测试。
 *
 * 重点覆盖：时间窗口（默认近 24h、跨度上限 24h）、起止时间倒置报参数错误、
 * 降采样 maxPoints 首尾必含、独立分页（默认 500 / 上限 1000）、
 * latestLocation 取区间内最后一点。
 */
class VehicleTrackTest extends TestCase
{
    use DatabaseTransactions;

    private const ENDPOINT = '/api/v1/vehicles';

    protected function setUp(): void
    {
        parent::setUp();

        // 本类只验证本地轨迹查询；回源 SimHub 属于独立集成路径，测试内 mock 掉，
        // 避免依赖真实模拟器（单元测试规范禁止真实网络/第三方调用）。
        $this->mock(SimHubTrackBackfillService::class, function ($mock): void {
            $mock->shouldReceive('backfill')->andReturn(0);
        });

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
            'org_code' => 'ORG-TRK-'.(++$sequence),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);

        return EmsAmbulance::create([
            'vehicle_code' => 'VEH-T'.$sequence,
            'plate_no' => '川A'.(4000 + $sequence).'急救',
            'org_id' => $org->id,
            'vehicle_type' => '监护型',
            'status' => 'STANDBY',
            'online' => true,
        ]);
    }

    private function addPoint(EmsAmbulance $vehicle, string $locatedAt, float $lng = 104.0, float $lat = 30.0): void
    {
        // ems_vehicle_track 为追加型日志表（无 updated_at），
        // 与生产链路 VehicleTrackIngestService 一致，用 insert 而非 Eloquent create
        VehicleTrack::query()->insert([
            'ambulance_id' => $vehicle->id,
            'located_at' => $locatedAt,
            'longitude' => $lng,
            'latitude' => $lat,
            'speed' => 60.5,
            'direction' => 90,
            'source' => 'DEVICE',
            'created_at' => now(),
        ]);
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson(self::ENDPOINT.'/1/track')->assertStatus(401);
    }

    public function test_车辆不存在_返回404且code为30001(): void
    {
        $this->getJson(self::ENDPOINT.'/999999/track')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_非数字id_路由不匹配返回404(): void
    {
        $this->getJson(self::ENDPOINT.'/abc/track')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_无轨迹_返回空列表且latest_location为null(): void
    {
        $vehicle = $this->createVehicle();

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/track");

        $response->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.list', [])
            ->assertJsonPath('data.latestLocation', null);
    }

    public function test_区间内轨迹按时间升序返回(): void
    {
        $vehicle = $this->createVehicle();
        $this->addPoint($vehicle, now()->subHours(3)->format('Y-m-d H:i:s'), 104.01, 30.01);
        $this->addPoint($vehicle, now()->subHours(1)->format('Y-m-d H:i:s'), 104.03, 30.03);
        $this->addPoint($vehicle, now()->subHours(2)->format('Y-m-d H:i:s'), 104.02, 30.02);

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/track");

        $response->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.list.0.longitude', 104.01)
            ->assertJsonPath('data.list.1.longitude', 104.02)
            ->assertJsonPath('data.list.2.longitude', 104.03)
            // latestLocation 为区间内最后一点
            ->assertJsonPath('data.latestLocation.longitude', 104.03);
    }

    public function test_区间外轨迹不返回(): void
    {
        $vehicle = $this->createVehicle();
        $this->addPoint($vehicle, now()->subHours(2)->format('Y-m-d H:i:s'));
        $this->addPoint($vehicle, now()->subDays(3)->format('Y-m-d H:i:s'));

        // 默认窗口为近 24h：3 天前的点不返回
        $this->getJson(self::ENDPOINT."/{$vehicle->id}/track")
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        // 显式收窄窗口后同样只返回窗口内点
        $start = now()->subHours(3)->format('Y-m-d H:i:s');
        $end = now()->subHour()->format('Y-m-d H:i:s');
        $this->getJson(self::ENDPOINT."/{$vehicle->id}/track?startTime=".urlencode($start).'&endTime='.urlencode($end))
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_开始时间晚于结束时间_返回参数错误(): void
    {
        $vehicle = $this->createVehicle();

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/track?"
            .'startTime='.urlencode('2026-11-05 12:00:00').'&endTime='.urlencode('2026-11-05 10:00:00'));

        $response->assertStatus(422)
            ->assertJsonPath('msg', '开始时间不能晚于结束时间');
    }

    public function test_时间区间超过24小时_返回参数错误(): void
    {
        $vehicle = $this->createVehicle();

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/track?"
            .'startTime='.urlencode('2026-11-01 00:00:00').'&endTime='.urlencode('2026-11-05 00:00:00'));

        $response->assertStatus(422)
            ->assertJsonPath('msg', '时间区间过大，请缩短查询范围');
    }

    public function test_max_points抽稀_首尾必含(): void
    {
        $vehicle = $this->createVehicle();
        // 6 个点：09:00 ~ 09:50，每 10 分钟一个
        foreach (range(0, 5) as $i) {
            $this->addPoint($vehicle, '2026-11-04 09:'.sprintf('%02d', $i * 10).':00', 104.0 + $i, 30.0);
        }

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/track?"
            .'startTime='.urlencode('2026-11-04 09:00:00').'&endTime='.urlencode('2026-11-04 10:00:00').'&maxPoints=3');

        $response->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.maxPoints', 3)
            // 首点 09:00（lng 104.0）与尾点 09:50（lng 109.0）必含
            // 注：整值浮点经 JSON 序列化为 104 而非 104.0
            ->assertJsonPath('data.list.0.longitude', 104)
            ->assertJsonPath('data.list.2.longitude', 109);
    }

    public function test_独立分页生效(): void
    {
        $vehicle = $this->createVehicle();
        foreach (range(0, 9) as $i) {
            $this->addPoint($vehicle, '2026-11-04 09:'.sprintf('%02d', $i).':00', 104.0 + $i, 30.0);
        }

        $this->getJson(self::ENDPOINT."/{$vehicle->id}/track?"
                .'startTime='.urlencode('2026-11-04 09:00:00').'&endTime='.urlencode('2026-11-04 10:00:00')
                .'&pageNum=2&pageSize=3')
            ->assertOk()
            ->assertJsonPath('data.pageNum', 2)
            ->assertJsonPath('data.pageSize', 3)
            ->assertJsonPath('data.total', 10)
            ->assertJsonCount(3, 'data.list')
            // 第 2 页从第 4 个点开始
            ->assertJsonPath('data.list.0.longitude', 107);
    }

    public function test_参数非法_pageSize超过1000上限_返回参数错误(): void
    {
        $vehicle = $this->createVehicle();

        // pageSize 上限 1000 由校验规则拦截，而非静默收敛
        $this->getJson(self::ENDPOINT."/{$vehicle->id}/track?pageSize=5000")
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
