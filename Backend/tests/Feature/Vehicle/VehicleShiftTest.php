<?php

namespace Tests\Feature\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\AmbulanceShift;
use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 班组排班查询（接口文档 01 §4.5.3）的语义测试。
 *
 * 重点覆盖：date 缺省当天、shiftType 过滤、空排班 syncStatus=NONE
 * （后端不做假数据兜底）、班组成员 crew 关联返回。
 */
class VehicleShiftTest extends TestCase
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
            'org_code' => 'ORG-SHI-'.(++$sequence),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);

        return EmsAmbulance::create([
            'vehicle_code' => 'VEH-S'.$sequence,
            'plate_no' => '川A'.(3000 + $sequence).'急救',
            'org_id' => $org->id,
            'vehicle_type' => '运输型',
            'status' => 'STANDBY',
            'online' => true,
        ]);
    }

    /** ems_ambulance_shift 无 updated_at 列，用 insertGetId 造数；start_at/end_at 为完整时间戳 */
    private function createShift(EmsAmbulance $vehicle, array $attributes = []): int
    {
        $today = now()->format('Y-m-d');

        return (int) AmbulanceShift::query()->insertGetId(array_merge([
            'ambulance_id' => $vehicle->id,
            'shift_date' => $today,
            'shift_type' => 'DAY',
            'start_at' => $today.' 08:00:00',
            'end_at' => $today.' 18:00:00',
            'created_at' => now(),
        ], $attributes), 'id');
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson(self::ENDPOINT.'/1/shifts')->assertStatus(401);
    }

    public function test_车辆不存在_返回404且code为30001(): void
    {
        $this->getJson(self::ENDPOINT.'/999999/shifts')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_非数字id_路由不匹配返回404(): void
    {
        $this->getJson(self::ENDPOINT.'/abc/shifts')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_默认查当天_无排班时sync_status为NONE(): void
    {
        $vehicle = $this->createVehicle();

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/shifts");

        $response->assertOk()
            ->assertJsonPath('data.vehicleId', (string) $vehicle->id)
            ->assertJsonPath('data.syncStatus', 'NONE')
            ->assertJsonPath('data.list', []);
    }

    public function test_有排班时sync_status为OK且返回crew(): void
    {
        $vehicle = $this->createVehicle();
        $shiftId = $this->createShift($vehicle, [
            'shift_type' => 'NIGHT',
            'start_at' => now()->format('Y-m-d').' 20:00:00',
            'end_at' => now()->addDay()->format('Y-m-d').' 08:00:00',
        ]);
        // biz_crew_member 无 updated_at 列，用 insert 造数
        \App\Models\BizCrewMember::query()->insert([
            'owner_type' => 'AMBULANCE_SHIFT',
            'owner_id' => $shiftId,
            'name' => '李四',
            'role' => '司机',
            'sort_no' => 1,
            'created_at' => now(),
        ]);

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/shifts");

        $response->assertOk()
            ->assertJsonPath('data.syncStatus', 'OK')
            ->assertJsonPath('data.list.0.shiftType', 'NIGHT')
            ->assertJsonPath('data.list.0.crew.0.name', '李四')
            ->assertJsonPath('data.list.0.crew.0.role', '司机');
    }

    public function test_按date过滤指定日期(): void
    {
        $vehicle = $this->createVehicle();
        $this->createShift($vehicle, ['shift_date' => now()->toDateString()]);
        $this->createShift($vehicle, [
            'shift_date' => '2026-11-01',
            'shift_type' => 'FULL',
        ]);

        $response = $this->getJson(self::ENDPOINT."/{$vehicle->id}/shifts?date=2026-11-01");

        $response->assertOk()
            ->assertJsonPath('data.date', '2026-11-01')
            ->assertJsonPath('data.syncStatus', 'OK');

        // 指定日期只有 FULL 班次
        $this->getJson(self::ENDPOINT."/{$vehicle->id}/shifts?date=2026-11-01")
            ->assertOk()
            ->assertJsonCount(1, 'data.list')
            ->assertJsonPath('data.list.0.shiftType', 'FULL');
    }

    public function test_按shift_type过滤(): void
    {
        $vehicle = $this->createVehicle();
        $this->createShift($vehicle, ['shift_type' => 'DAY']);
        $this->createShift($vehicle, [
            'shift_type' => 'NIGHT',
            'start_at' => now()->format('Y-m-d').' 20:00:00',
            'end_at' => now()->addDay()->format('Y-m-d').' 08:00:00',
        ]);

        $this->getJson(self::ENDPOINT."/{$vehicle->id}/shifts?shiftType=NIGHT")
            ->assertOk()
            ->assertJsonCount(1, 'data.list')
            ->assertJsonPath('data.list.0.shiftType', 'NIGHT');
    }

    public function test_参数非法_日期格式错误_返回参数错误(): void
    {
        $vehicle = $this->createVehicle();

        $this->getJson(self::ENDPOINT."/{$vehicle->id}/shifts?date=2026/11/01")
            ->assertStatus(422);
    }

    public function test_参数非法_班次类型受限_返回参数错误(): void
    {
        $vehicle = $this->createVehicle();

        $this->getJson(self::ENDPOINT."/{$vehicle->id}/shifts?shiftType=NOON")
            ->assertStatus(422);
    }
}
