<?php

namespace Tests\Feature\Role;

use App\Models\SysPermissionPage;
use App\Models\SysRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * GET /api/v1/roles — 角色权限列表。
 */
class RoleListTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/roles';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_返回角色权限与用户数(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();

        $permission = SysPermissionPage::query()->firstOrCreate(
            ['name' => 'dispatch:event'],
            ['display_name' => '急救事件', 'module' => 'dispatch', 'sort_no' => 1, 'visible' => true, 'guard_name' => 'api']
        );
        $role->permissions()->sync([$permission->id]);

        DB::table('sys_user_role')->insert([
            'user_id' => $viewer->id,
            'role_id' => $role->id,
            'model_type' => 'user',
        ]);

        $response = $this->actingAsWithPermission($viewer, 'system:role')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true);

        $item = collect($response->json('data'))->firstWhere('code', $role->name);

        $this->assertNotNull($item);
        $this->assertSame(['dispatch:event'], $item['permissions']);
        $this->assertSame(1, $item['userCount']);
        $this->assertIsInt($item['version']);
        $this->assertIsString($item['updatedAt']);
    }

    public function test_角色无权限时返回空数组(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();

        $item = collect($this->actingAsWithPermission($viewer, 'system:role')->getJson(self::URL)->json('data'))
            ->firstWhere('code', $role->name);

        $this->assertNotNull($item);
        $this->assertSame([], $item['permissions']);
        $this->assertSame(0, $item['userCount']);
    }

    public function test_列表元素字段结构完整(): void
    {
        $viewer = User::factory()->create();
        $this->createRole();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->getJson(self::URL)
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'code', 'name', 'description', 'permissions', 'userCount', 'version', 'updatedAt'],
                ],
            ]);
    }

    public function test_已软删除角色不出现在列表(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();
        $role->delete();

        $item = collect($this->actingAsWithPermission($viewer, 'system:role')->getJson(self::URL)->json('data'))
            ->firstWhere('code', $role->name);

        $this->assertNull($item);
    }

    private function createRole(array $overrides = []): SysRole
    {
        return SysRole::create(array_merge([
            'name' => 'TEST_'.strtoupper(substr(uniqid(), -6)),
            'display_name' => '测试角色',
            'description' => '测试用角色',
            'sort_no' => 999,
            'status' => 'ENABLED',
            'guard_name' => 'api',
        ], $overrides));
    }
}
