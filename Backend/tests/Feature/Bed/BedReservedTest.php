<?php

namespace Tests\Feature\Bed;

use App\Models\Bed;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 预留床位列表（接口文档 4.3.7）的语义测试。
 *
 * 重点：只返回 RESERVED 状态；预留人经 reserved_by 关联 sys_user；
 * 返回预留原因与截止时间。
 */
class BedReservedTest extends TestCase
{
    use DatabaseTransactions;

    private const ENDPOINT = '/api/v1/beds/reserved';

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
        return OrgOrganization::create([
            'org_code' => uniqid('O'),
            'name' => $name,
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
    }

    private function createDept(OrgOrganization $org, string $name = '急诊科'): OrgDepartment
    {
        return OrgDepartment::create(['org_id' => $org->id, 'name' => $name, 'code' => uniqid('D')]);
    }

    private function createSysUser(string $name): int
    {
        return (int) DB::table('sys_user')->insertGetId([
            'login_name' => uniqid('u'),
            'password_hash' => 'not-used-in-tests',
            'name' => $name,
            'status' => 'ENABLED',
        ]);
    }

    private function createReservedBed(array $attributes = []): Bed
    {
        static $sequence = 0;
        $org = $this->createOrg();
        $dept = $this->createDept($org);

        return Bed::create(array_merge([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => 'R'.(++$sequence),
            'is_effective' => 1,
            'bed_status' => Bed::STATUS_RESERVED,
            'reserve_reason' => '转诊待接收',
            'reserved_until' => Carbon::parse('2026-11-02 18:00:00'),
        ], $attributes));
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson(self::ENDPOINT)->assertStatus(401);
    }

    public function test_只返回预留状态床位(): void
    {
        $this->createReservedBed();
        $this->createReservedBed(['bed_status' => Bed::STATUS_AVAILABLE]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.bedStatus', Bed::STATUS_RESERVED);
    }

    public function test_预留字段与文档一致(): void
    {
        $org = $this->createOrg('省人民医院');
        $dept = $this->createDept($org, 'ICU');
        $userId = $this->createSysUser('王五');
        $bed = $this->createReservedBed([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'reserved_by' => $userId,
        ]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonCount(9, 'data.list.0')
            ->assertJsonPath('data.list.0.id', (string) $bed->id)
            ->assertJsonPath('data.list.0.bedNo', $bed->bed_no)
            ->assertJsonPath('data.list.0.deptId', (string) $dept->id)
            ->assertJsonPath('data.list.0.deptName', 'ICU')
            ->assertJsonPath('data.list.0.orgName', '省人民医院')
            ->assertJsonPath('data.list.0.reserveReason', '转诊待接收')
            ->assertJsonPath('data.list.0.reservedUntil', '2026-11-02 18:00:00')
            ->assertJsonPath('data.list.0.reservedByName', '王五');
    }

    public function test_按org_id与dept_id过滤(): void
    {
        $org = $this->createOrg();
        $dept = $this->createDept($org);
        $this->createReservedBed();
        $this->createReservedBed(['org_id' => $org->id, 'dept_id' => $dept->id]);

        $this->getJson(self::ENDPOINT.'?orgId='.$org->id)
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->getJson(self::ENDPOINT.'?deptId='.$dept->id)
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_关键字匹配床号与预留原因(): void
    {
        $this->createReservedBed(['bed_no' => '06']);
        $this->createReservedBed(['reserve_reason' => '术后观察']);

        $this->getJson(self::ENDPOINT.'?keyword=06')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->getJson(self::ENDPOINT.'?keyword='.urlencode('术后'))
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_按预留截止时间升序排列(): void
    {
        $late = $this->createReservedBed(['reserved_until' => Carbon::parse('2026-11-03 12:00:00')]);
        $early = $this->createReservedBed(['reserved_until' => Carbon::parse('2026-11-02 09:00:00')]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.list.0.id', (string) $early->id)
            ->assertJsonPath('data.list.1.id', (string) $late->id);
    }

    public function test_分页正确(): void
    {
        foreach (range(1, 3) as $i) {
            $this->createReservedBed();
        }

        $this->getJson(self::ENDPOINT.'?pageNum=1&pageSize=2')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonCount(2, 'data.list');
    }

    public function test_无预留床位_返回空列表(): void
    {
        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.list');
    }

    public function test_参数非法_关键字超长_返回参数错误(): void
    {
        $this->getJson(self::ENDPOINT.'?keyword='.str_repeat('x', 192))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
