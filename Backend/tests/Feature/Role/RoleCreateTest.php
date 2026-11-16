<?php

namespace Tests\Feature\Role;

use App\Models\SysRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * POST /api/v1/roles — 新增角色。
 */
class RoleCreateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/roles';

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL, ['code' => 'TEST_ROLE', 'name' => '测试角色'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_仅必填项创建成功(): void
    {
        $viewer = User::factory()->create();
        $code = 'TEST_'.strtoupper(substr(uniqid(), -6));

        $response = $this->actingAsWithPermission($viewer, 'system:role')->postJson(self::URL, [
            'code' => $code,
            'name' => '急救组长',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '创建成功')
            ->assertJsonPath('data.code', $code)
            ->assertJsonPath('data.name', '急救组长')
            ->assertJsonPath('data.permissions', [])
            ->assertJsonPath('data.userCount', 0);

        $this->assertDatabaseHas('sys_role', [
            'name' => $code,
            'display_name' => '急救组长',
            'status' => 'ENABLED',
        ]);
    }

    public function test_角色编码自动大写归一(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAsWithPermission($viewer, 'system:role')->postJson(self::URL, [
            'code' => 'lower_case_role',
            'name' => '小写编码角色',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.code', 'LOWER_CASE_ROLE');
    }

    public function test_角色编码重复返回409(): void
    {
        $viewer = User::factory()->create();
        $code = 'DUP_'.strtoupper(substr(uniqid(), -6));

        SysRole::create([
            'name' => $code,
            'display_name' => '已存在角色',
            'sort_no' => 900,
            'status' => 'ENABLED',
            'guard_name' => 'api',
        ]);

        $this->actingAsWithPermission($viewer, 'system:role')
            ->postJson(self::URL, ['code' => $code, 'name' => '重复角色'])
            ->assertStatus(409)
            ->assertJsonPath('code', 30003);
    }

    public function test_角色编码格式非法返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->postJson(self::URL, ['code' => '1_BAD', 'name' => '非法编码'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_角色名称缺失返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->postJson(self::URL, ['code' => 'NO_NAME_ROLE'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_角色名称超长返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->postJson(self::URL, ['code' => 'LONG_NAME_ROLE', 'name' => str_repeat('长', 21)])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_初始权限创建并落库(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAsWithPermission($viewer, 'system:role')->postJson(self::URL, [
            'code' => 'WITH_PERM_ROLE',
            'name' => '带权限角色',
            'description' => '创建时即分配权限',
            'permissions' => ['dispatch:event', 'warning:overview'],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.permissions', ['dispatch:event', 'warning:overview']);

        $roleId = (int) $response->json('data.id');

        $this->assertSame(2, DB::table('sys_role_page')->where('role_id', $roleId)->count());
    }

    public function test_非法权限编码返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->postJson(self::URL, [
                'code' => 'BAD_PERM_ROLE',
                'name' => '非法权限角色',
                'permissions' => ['unknown:permission'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
