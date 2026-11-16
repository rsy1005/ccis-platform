<?php

namespace Tests\Feature\Role;

use App\Models\SysPermissionPage;
use App\Models\SysRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PUT /api/v1/roles/{id}/permissions — 保存角色权限（全量覆盖 + 乐观锁）。
 */
class RolePermissionSaveTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->putJson('/api/v1/roles/1/permissions', ['permissionCodes' => [], 'version' => 1])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_全量覆盖成功(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();
        $role->permissions()->sync([$this->permission('dispatch:event'), $this->permission('warning:overview')]);

        $version = $this->version($viewer, $role->id);

        $response = $this->actingAsWithPermission($viewer, 'system:role')->putJson('/api/v1/roles/'.$role->id.'/permissions', [
            'permissionCodes' => ['quality:board'],
            'version' => $version,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '保存成功')
            ->assertJsonPath('data.permissions', ['quality:board']);

        $this->assertSame(1, DB::table('sys_role_page')->where('role_id', $role->id)->count());
        $this->assertGreaterThan($version, (int) $response->json('data.version'));
    }

    public function test_空数组清空权限(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();
        $role->permissions()->sync([$this->permission('dispatch:event')]);

        $version = $this->version($viewer, $role->id);

        $response = $this->actingAsWithPermission($viewer, 'system:role')->putJson('/api/v1/roles/'.$role->id.'/permissions', [
            'permissionCodes' => [],
            'version' => $version,
        ]);

        $response->assertStatus(200)->assertJsonPath('data.permissions', []);
        $this->assertSame(0, DB::table('sys_role_page')->where('role_id', $role->id)->count());
    }

    public function test_权限编码去重(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();
        $version = $this->version($viewer, $role->id);

        $response = $this->actingAsWithPermission($viewer, 'system:role')->putJson('/api/v1/roles/'.$role->id.'/permissions', [
            'permissionCodes' => ['dispatch:event', 'dispatch:event'],
            'version' => $version,
        ]);

        $response->assertStatus(200)->assertJsonPath('data.permissions', ['dispatch:event']);
        $this->assertSame(1, DB::table('sys_role_page')->where('role_id', $role->id)->count());
    }

    public function test_版本冲突返回409(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->putJson('/api/v1/roles/'.$role->id.'/permissions', [
                'permissionCodes' => ['dispatch:event'],
                'version' => 1,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_非法权限编码返回422(): void
    {
        $viewer = User::factory()->create();
        $role = $this->createRole();
        $version = $this->version($viewer, $role->id);

        $this->actingAsWithPermission($viewer, 'system:role')
            ->putJson('/api/v1/roles/'.$role->id.'/permissions', [
                'permissionCodes' => ['unknown:permission'],
                'version' => $version,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_角色不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAsWithPermission($viewer, 'system:role')
            ->putJson('/api/v1/roles/99999999/permissions', [
                'permissionCodes' => [],
                'version' => 1,
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    private function permission(string $code): int
    {
        return (int) SysPermissionPage::query()->firstOrCreate(
            ['name' => $code],
            [
                'display_name' => $code,
                'module' => explode(':', $code)[0],
                'sort_no' => 0,
                'visible' => true,
                'guard_name' => 'api',
            ]
        )->id;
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
