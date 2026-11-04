<?php

namespace Tests\Feature\Bed;

use App\Enums\DeviceStatus;
use App\Models\Bed;
use App\Models\DevDevice;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 床位绑定设备列表接口（接口文档 4.3.8）的语义测试。
 *
 * 重点覆盖：
 *   - 床位不存在返回 404/30001；未登录 401；path id 非数字返回 422/10001；
 *   - 响应字段命名与文档一致（code / type，而非库字段 device_code / device_type）；
 *   - 机构 / 科室名称经关联取得；
 *   - status / type 过滤、分页结构与默认排序（id 升序）；
 *   - 床位存在但无设备时返回空列表。
 */
class BedDeviceTest extends TestCase
{
    use DatabaseTransactions;

    private const ENDPOINT = '/api/v1/beds';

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

    /** 创建一张床位（默认有效、空床，挂在独立机构/科室下） */
    private function createBed(array $attributes = []): Bed
    {
        static $sequence = 0;
        $org = OrgOrganization::create([
            'org_code' => 'ORG-'.uniqid(),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
        $dept = OrgDepartment::create(['org_id' => $org->id, 'name' => '急诊科']);

        return Bed::create(array_merge([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => 'BED-'.(++$sequence),
            'is_effective' => 1,
            'bed_status' => Bed::STATUS_AVAILABLE,
        ], $attributes));
    }

    /** 给床位绑定一台设备（默认监护仪、已绑定、采集中） */
    private function createDevice(Bed $bed, array $attributes = []): DevDevice
    {
        static $sequence = 0;

        return DevDevice::create(array_merge([
            'device_code' => 'DEV-'.(++$sequence),
            'name' => '床旁设备'.$sequence,
            'device_type' => 'MONITOR',
            'bed_id' => $bed->id,
            'status' => DevDevice::STATUS_BOUND,
            'collection_status' => DevDevice::COLLECTION_COLLECTING,
        ], $attributes));
    }

    public function test_未登录_返回401(): void
    {
        // 覆盖 setUp 的登录态：重建应用后以匿名身份请求
        $this->refreshApplication();

        $response = $this->getJson(self::ENDPOINT.'/1/devices');

        $response->assertStatus(401);
    }

    public function test_id非数字_返回参数错误(): void
    {
        $response = $this->getJson(self::ENDPOINT.'/abc/devices');

        $response->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_床位不存在_返回404且code为30001(): void
    {
        $response = $this->getJson(self::ENDPOINT.'/999999/devices');

        $response->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '床位不存在');
    }

    public function test_床位已软删_视为不存在(): void
    {
        $bed = $this->createBed();
        $this->createDevice($bed);
        $bed->delete();

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices");

        $response->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_正常返回_字段命名与文档一致(): void
    {
        $bed = $this->createBed();
        $device = $this->createDevice($bed, ['collection_status' => DevDevice::COLLECTION_STOPPED]);

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices");

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonCount(1, 'data.list')
            ->assertJsonStructure(['data' => [
                'pageNum',
                'pageSize',
                'total',
                'list' => [[
                    'id',
                    'code',
                    'name',
                    'type',
                    'orgName',
                    'deptName',
                    'status',
                    'collectionStatus',
                ]],
            ]])
            ->assertJsonPath('data.list.0.id', (string) $device->id)
            ->assertJsonPath('data.list.0.code', $device->device_code)
            ->assertJsonPath('data.list.0.name', $device->name)
            ->assertJsonPath('data.list.0.type', 'MONITOR')
            ->assertJsonPath('data.list.0.status', 'BOUND')
            ->assertJsonPath('data.list.0.collectionStatus', 'STOPPED');
    }

    public function test_org_name与dept_name经关联正确返回(): void
    {
        $org = OrgOrganization::create([
            'org_code' => 'ORG-1',
            'name' => '协和医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
        $dept = OrgDepartment::create(['org_id' => $org->id, 'name' => '心内科']);

        $bed = $this->createBed();
        $this->createDevice($bed, ['org_id' => $org->id, 'dept_id' => $dept->id]);

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices");

        $response->assertOk()
            ->assertJsonPath('data.list.0.orgName', '协和医院')
            ->assertJsonPath('data.list.0.deptName', '心内科');
    }

    public function test_未关联机构科室时名称为null且设备行不丢失(): void
    {
        $bed = $this->createBed();
        $this->createDevice($bed);

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices");

        $response->assertOk()
            ->assertJsonCount(1, 'data.list')
            ->assertJsonPath('data.list.0.orgName', null)
            ->assertJsonPath('data.list.0.deptName', null);
    }

    public function test_按status过滤(): void
    {
        $bed = $this->createBed();
        $this->createDevice($bed, ['status' => DevDevice::STATUS_BOUND]);
        // 权威库 dev_device.status 枚举：IDLE / BOUND / IN_USE / MAINTENANCE（无 UNBOUND）
        $this->createDevice($bed, ['status' => DeviceStatus::IDLE]);

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices?status=".DeviceStatus::IDLE->value);

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.status', DeviceStatus::IDLE->value);
    }

    public function test_按type过滤(): void
    {
        $bed = $this->createBed();
        $this->createDevice($bed, ['device_type' => 'MONITOR']);
        $this->createDevice($bed, ['device_type' => 'CAMERA']);

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices?type=CAMERA");

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.type', 'CAMERA');
    }

    public function test_分页参数与默认排序生效(): void
    {
        $bed = $this->createBed();
        $first = $this->createDevice($bed);
        $second = $this->createDevice($bed);
        $third = $this->createDevice($bed);

        // pageSize=2：第一页应为 id 升序的前两台
        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices?pageNum=1&pageSize=2");

        $response->assertOk()
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 2)
            ->assertJsonPath('data.total', 3)
            ->assertJsonCount(2, 'data.list')
            ->assertJsonPath('data.list.0.code', $first->device_code)
            ->assertJsonPath('data.list.1.code', $second->device_code);

        // 第二页只剩最后一台
        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices?pageNum=2&pageSize=2");

        $response->assertOk()
            ->assertJsonPath('data.pageNum', 2)
            ->assertJsonPath('data.total', 3)
            ->assertJsonCount(1, 'data.list')
            ->assertJsonPath('data.list.0.code', $third->device_code);
    }

    public function test_page_size超过上限_返回参数错误(): void
    {
        // 分页规则统一在 paginationRules()：超过 max_size 直接判参数错误
        $bed = $this->createBed();

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices?pageSize=500");

        $response->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_只返回目标床位的设备(): void
    {
        $bedA = $this->createBed();
        $bedB = $this->createBed();
        $this->createDevice($bedA);
        $this->createDevice($bedB);

        $response = $this->getJson(self::ENDPOINT."/{$bedA->id}/devices");

        $response->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_床位存在但无设备_返回空列表(): void
    {
        $bed = $this->createBed();

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices");

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.list');
    }

    public function test_软删设备不出现在列表中(): void
    {
        $bed = $this->createBed();
        $device = $this->createDevice($bed);
        $device->delete();

        $response = $this->getJson(self::ENDPOINT."/{$bed->id}/devices");

        $response->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.list');
    }
}
