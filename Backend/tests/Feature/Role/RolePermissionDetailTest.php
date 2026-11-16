<?php

namespace Tests\Feature\Role;

use App\Models\SysPermissionPage;
use App\Models\SysRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/roles/{id}/permissions — 角色权限详情。
 */
class RolePermissionDetailTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->getJson('/api/v1/roles/1/permissions')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_返回角色与全部权限点(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();

        $response = $this->actingAsWithPermission($viewer, 'system:role')->getJson('/api/v1/roles/'.$role->id.'/permissions');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.role.code', $role->name)
            ->assertJsonStructure([
                'data' => [
                    'role' => ['id', 'code', 'name', 'description', 'permissions', 'userCount', 'version', 'updatedAt'],
                    'allPermissions' => [
                        '*' => ['code', 'name', 'module', 'actions'],
                    ],
                ],
            ]);
    }

    public function test_权限勾选初始值正确(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();

        $permission = SysPermissionPage::query()->firstOrCreate(
            ['name' => 'quality:board'],
            ['display_name' => '质控整改看板', 'module' => 'quality', 'sort_no' => 8, 'visible' => true, 'guard_name' => 'api']
        );
        $role->permissions()->sync([$permission->id]);

        $response = $this->actingAsWithPermission($viewer, 'system:role')->getJson('/api/v1/roles/'.$role->id.'/permissions');

        $response->assertJsonPath('data.role.permissions', ['quality:board']);
    }

    public function test_角色不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->getJson('/api/v1/roles/99999999/permissions')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    private function createRole(): SysRole
    {
        return SysRole::create([
            'name' => 'TEST_'.strtoupper(substr(uniqid(), -6)),
            'display_name' => '测试角色',
            'description' => '测试用角色',
            'sort_no' => 999,
            'status' => 'ENABLED',
            'guard_name' => 'api',
        ]);
    }
}
