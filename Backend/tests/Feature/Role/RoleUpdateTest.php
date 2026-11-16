<?php

namespace Tests\Feature\Role;

use App\Models\SysRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/roles/{id} — 编辑角色。
 */
class RoleUpdateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->putJson('/api/v1/roles/1', ['name' => '测试角色', 'version' => 1])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_更新名称与描述成功(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();
        $version = $this->version($viewer, $role->id);

        $response = $this->actingAsWithPermission($viewer, 'system:role')->putJson('/api/v1/roles/'.$role->id, [
            'name' => '急救组长',
            'description' => '负责急救事件现场指挥、资源协调与交接',
            'version' => $version,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '更新成功')
            ->assertJsonPath('data.name', '急救组长');

        $this->assertDatabaseHas('sys_role', [
            'id' => $role->id,
            'display_name' => '急救组长',
        ]);
    }

    public function test_版本号缺失返回422(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->putJson('/api/v1/roles/'.$role->id, ['name' => '急救组长'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_版本号不一致返回409(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->putJson('/api/v1/roles/'.$role->id, [
                'name' => '急救组长',
                'version' => 1,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_角色不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->putJson('/api/v1/roles/99999999', [
                'name' => '不存在的角色',
                'version' => 1,
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_角色编码不可修改(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();
        $version = $this->version($viewer, $role->id);

        $this->actingAsWithPermission($viewer, 'system:role')
            ->putJson('/api/v1/roles/'.$role->id, [
                'code' => 'HACKED_CODE',
                'name' => '新名称',
                'version' => $version,
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('sys_role', [
            'id' => $role->id,
            'name' => $role->name,
            'display_name' => '新名称',
        ]);
    }

    private function version(User $viewer, int $roleId): int
    {
        return (int) $this->actingAsWithPermission($viewer, 'system:role')
            ->getJson('/api/v1/roles/'.$roleId.'/permissions')
            ->json('data.role.version');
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
