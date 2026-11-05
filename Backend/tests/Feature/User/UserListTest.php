<?php

namespace Tests\Feature\User;

use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/users — 医务人员列表。
 */
class UserListTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/users';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_默认分页查询成功(): void
    {
        $viewer = User::factory()->create();
        $baseline = User::query()->count();

        User::factory()->count(3)->create();

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 20);

        // 测试库存在基线数据，断言增量而非绝对值
        $this->assertSame($baseline + 3, $response->json('data.total'));
    }

    public function test_按机构筛选(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();
        User::factory()->count(2)->create(['org_id' => $org->id]);
        User::factory()->count(3)->create(['org_id' => null]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 2);
    }

    public function test_按状态筛选(): void
    {
        $viewer = User::factory()->create();
        User::factory()->count(2)->create(['status' => 'ENABLED']);
        User::factory()->count(3)->create(['status' => 'DISABLED']);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?status=DISABLED');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 3);
    }

    public function test_关键字匹配登录名姓名手机号(): void
    {
        $viewer = User::factory()->create();
        User::factory()->create(['name' => '张三']);
        User::factory()->create(['login_name' => 'zhangsan_doc']);
        User::factory()->create(['phone' => '13900001111']);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?keyword=张三');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 1);
    }

    public function test_分页参数生效(): void
    {
        $viewer = User::factory()->create();
        $baseline = User::query()->count();

        User::factory()->count(5)->create();

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageNum=1&pageSize=3');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', $baseline + 5);

        $this->assertCount(3, $response->json('data.list'));
    }

    public function test_page_size超过上限返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_非法状态枚举返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?status=NOT_VALID')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_返回数据结构完整(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200);
        $this->assertNotEmpty($response->json('data.list'));

        $first = $response->json('data.list')[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('loginName', $first);
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayHasKey('status', $first);
        $this->assertArrayHasKey('orgId', $first);
        $this->assertArrayHasKey('orgName', $first);
        $this->assertArrayHasKey('deptId', $first);
        $this->assertArrayHasKey('deptName', $first);
        $this->assertArrayHasKey('roleCodes', $first);
        $this->assertArrayHasKey('roleNames', $first);
    }

    public function test_不返回密码哈希(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        foreach ($response->json('data.list') as $item) {
            $this->assertArrayNotHasKey('passwordHash', $item);
            $this->assertArrayNotHasKey('password', $item);
        }
    }
}
