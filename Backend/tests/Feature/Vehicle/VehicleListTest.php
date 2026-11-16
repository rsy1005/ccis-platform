<?php

namespace Tests\Feature\Vehicle;

use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 车辆台账列表（接口文档 01 §4.5.1）的语义测试。
 *
 * 重点覆盖：orgId/status/online 过滤、keyword 模糊匹配车牌与车辆编码、
 * 分页结构 {pageNum,pageSize,total,list}、orgName 关联返回。
 */
class VehicleListTest extends TestCase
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

    private function createOrg(string $name = '华西医院'): OrgOrganization
    {
        static $sequence = 0;

        return OrgOrganization::create([
            'org_code' => 'ORG-VEH-'.(++$sequence),
            'name' => $name,
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
    }

    /** 创建一辆救护车（默认待命、在线） */
    private function createVehicle(array $attributes = []): \App\Models\EmsAmbulance
    {
        static $sequence = 0;
        $org = $this->createOrg();
        $n = ++$sequence;

        return \App\Models\EmsAmbulance::create(array_merge([
            'vehicle_code' => 'VEH-'.$n,
            'plate_no' => '川A'.(1000 + $n).'急救',
            'org_id' => $org->id,
            'vehicle_type' => '监护型',
            'status' => 'STANDBY',
            'online' => true,
            'current_driver_name' => '司机'.$n,
            'crew_names' => ['医生'.$n, '护士'.$n],
            'ext_source' => 'FLEET',
            'ext_id' => 'EXT-'.$n,
            'sync_status' => 'OK',
        ], $attributes));
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson(self::ENDPOINT)->assertStatus(401);
    }

    public function test_无车辆_返回空分页(): void
    {
        // 共享测试库存在基线车辆：用新机构过滤出确定无车的范围
        $org = $this->createOrg();

        $this->getJson(self::ENDPOINT.'?orgId='.$org->id)
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.list');
    }

    public function test_列表字段与org_name正确(): void
    {
        $vehicle = $this->createVehicle();

        $response = $this->getJson(self::ENDPOINT.'?orgId='.$vehicle->org_id);

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.vehicleCode', $vehicle->vehicle_code)
            ->assertJsonPath('data.list.0.status', 'STANDBY')
            ->assertJsonPath('data.list.0.orgName', '华西医院')
            ->assertJsonPath('data.list.0.currentDriverName', $vehicle->current_driver_name)
            ->assertJsonStructure(['data' => ['list' => [[
                'id', 'vehicleCode', 'plateNo', 'vehicleType', 'orgId', 'status',
                'online', 'currentDriverId', 'currentDriverName', 'crewNames',
                'extSource', 'extId', 'syncedAt', 'syncStatus', 'lastLocatedAt', 'orgName',
            ]]]]);
    }

    public function test_按status过滤(): void
    {
        $org = $this->createOrg();
        $this->createVehicle(['org_id' => $org->id, 'status' => 'STANDBY']);
        $this->createVehicle(['org_id' => $org->id, 'status' => 'DISPATCHED']);

        $this->getJson(self::ENDPOINT.'?orgId='.$org->id.'&status=DISPATCHED')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.status', 'DISPATCHED');
    }

    public function test_按online过滤(): void
    {
        $org = $this->createOrg();
        $this->createVehicle(['org_id' => $org->id, 'online' => true]);
        $this->createVehicle(['org_id' => $org->id, 'online' => false]);

        // boolean 规则只接受 0/1（"true"/"false" 字符串会被 422 拒绝）
        $this->getJson(self::ENDPOINT.'?orgId='.$org->id.'&online=0')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->getJson(self::ENDPOINT.'?orgId='.$org->id.'&online=1')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_按orgId过滤(): void
    {
        $this->createVehicle();
        $other = $this->createVehicle();
        $other->update(['org_id' => $this->createOrg('省人民医院')->id]);

        $this->getJson(self::ENDPOINT.'?orgId='.$other->org_id)
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.orgName', '省人民医院');
    }

    public function test_关键字匹配车牌与车辆编码(): void
    {
        $this->createVehicle(['plate_no' => '川B7777转运', 'vehicle_code' => 'VEH-X1']);
        $this->createVehicle(['plate_no' => '川A9999急救', 'vehicle_code' => 'VEH-X2']);

        $this->getJson(self::ENDPOINT.'?keyword='.urlencode('7777'))
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->getJson(self::ENDPOINT.'?keyword=VEH-X2')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_分页正确(): void
    {
        $org = $this->createOrg();
        foreach (range(1, 3) as $i) {
            $this->createVehicle(['org_id' => $org->id]);
        }

        $this->getJson(self::ENDPOINT.'?orgId='.$org->id.'&pageNum=1&pageSize=2')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 2)
            ->assertJsonCount(2, 'data.list');

        // 默认按 id 倒序：第一页为最新的两辆
        $this->getJson(self::ENDPOINT.'?orgId='.$org->id.'&pageNum=2&pageSize=2')
            ->assertOk()
            ->assertJsonCount(1, 'data.list');
    }

    public function test_参数非法_status取值受限_返回参数错误(): void
    {
        $this->getJson(self::ENDPOINT.'?status=INVALID')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_参数非法_关键字超长_返回参数错误(): void
    {
        $this->getJson(self::ENDPOINT.'?keyword='.str_repeat('x', 65))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
