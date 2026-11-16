<?php

namespace Tests\Feature\Foundation;

use App\Models\SysPermissionPage;
use App\Models\SysRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 页面级 RBAC 中间件与登录用户权限码（agent.md RBAC 启用条款）。
 */
class PermissionMiddlewareTest extends TestCase
{
    use DatabaseTransactions;

    public function test_普通用户访问用户管理返回403(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/users', $this->authHeadersFor($user))
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_拥有页面权限的用户可访问用户管理(): void
    {
        $user = User::factory()->create();
        $this->assignRole($user, 'USER_MANAGER', ['system:user']);

        $this->getJson('/api/v1/users', $this->authHeadersFor($user))
            ->assertStatus(200);
    }

    public function test_ADMIN角色无需页面授权即可访问用户管理(): void
    {
        $user = User::factory()->create();
        $this->assignRole($user, 'ADMIN', []);

        $this->getJson('/api/v1/users', $this->authHeadersFor($user))
            ->assertStatus(200);
    }

    public function test_无角色访问角色管理返回403(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/roles', $this->authHeadersFor($user))
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_me返回主角色与页面权限码(): void
    {
        $user = User::factory()->create();
        $this->assignRole($user, 'ADMIN', []);

        $response = $this->getJson('/api/v1/auth/me', $this->authHeadersFor($user))
            ->assertOk()
            ->assertJsonPath('data.roleCode', 'ADMIN');

        $this->assertContains('system:user', $response->json('data.pages'));
    }

    /**
     * 建角色并绑定页面权限；需要复用共享库已有角色/权限时按唯一键取回。
     *
     * @param  array<int, string>  $pageCodes
     */
    private function assignRole(User $user, string $roleCode, array $pageCodes): void
    {
        $role = SysRole::query()->firstOrCreate(
            ['name' => $roleCode],
            [
                'display_name' => $roleCode,
                'status' => 'ENABLED',
                'sort_no' => 10,
                'guard_name' => 'api',
            ]
        );

        $linked = DB::table('sys_user_role')
            ->where('user_id', $user->id)
            ->where('role_id', $role->id)
            ->where('model_type', 'user')
            ->exists();

        if (! $linked) {
            DB::table('sys_user_role')->insert([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'model_type' => 'user',
            ]);
        }

        foreach ($pageCodes as $code) {
            $permission = SysPermissionPage::query()->firstOrCreate(
                ['name' => $code],
                [
                    'display_name' => $code,
                    'module' => 'system',
                    'sort_no' => 1,
                    'visible' => true,
                    'guard_name' => 'api',
                ]
            );

            $hasPage = DB::table('sys_role_page')
                ->where('role_id', $role->id)
                ->where('permission_id', $permission->id)
                ->exists();

            if (! $hasPage) {
                DB::table('sys_role_page')->insert([
                    'role_id' => $role->id,
                    'permission_id' => $permission->id,
                ]);
            }
        }
    }
}
