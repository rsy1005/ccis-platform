<?php

namespace Tests;

use App\Models\SysPermissionPage;
use App\Models\SysRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guardAgainstUnsafeRefreshDatabase();
        $this->guardAgainstBusinessDatabase();
    }

    /**
     * 禁止在共享测试库上使用 RefreshDatabase。
     *
     * 本项目库结构由建表脚本维护，migrations 只覆盖少量表；RefreshDatabase 会执行
     * migrate:fresh 删掉整库，再按迁移重建，导致其余表全部消失。共享测试库只能使用
     * DatabaseTransactions。确需重建表结构时，由 DBA 按建表脚本准备。
     */
    private function guardAgainstUnsafeRefreshDatabase(): void
    {
        if (! in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            return;
        }

        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");
        $database = (string) config("database.connections.{$connection}.database");

        if ($driver === 'sqlite' && $database === ':memory:') {
            return;
        }

        throw new RuntimeException(
            '禁止在共享测试库使用 RefreshDatabase（会执行 migrate:fresh 删库），'
            .'请改用 DatabaseTransactions；当前库：'.$database
        );
    }

    /**
     * 以 ADMIN 角色登录：系统配置类功能测试的默认操作人。
     *
     * RBAC 启用后，用户/科室/专家/值班等管理接口要求页面权限；
     * 功能测试关注业务行为，不重复构造细粒度授权，统一给操作人 ADMIN 角色。
     */
    protected function actingAsAdmin(User $user): static
    {
        $this->grantRole($user, 'ADMIN');

        return $this->actingAs($user, 'api');
    }

    /**
     * 以指定页面权限登录：角色计数类测试用独立测试角色，避免污染 ADMIN。
     */
    protected function actingAsWithPermission(User $user, string $pageCode): static
    {
        $roleCode = 'TEST_'.strtoupper(str_replace(':', '_', $pageCode));

        $role = SysRole::query()->firstOrCreate(
            ['name' => $roleCode],
            [
                'display_name' => $roleCode,
                'status' => 'ENABLED',
                'sort_no' => 90,
                'guard_name' => 'api',
            ]
        );

        $permission = SysPermissionPage::query()->firstOrCreate(
            ['name' => $pageCode],
            [
                'display_name' => $pageCode,
                'module' => explode(':', $pageCode)[0],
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

        $this->grantRole($user, $roleCode);

        return $this->actingAs($user, 'api');
    }

    private function grantRole(User $user, string $roleCode): void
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

        if ($role->status !== 'ENABLED') {
            $role->forceFill(['status' => 'ENABLED'])->saveQuietly();
        }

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
    }

    /**
     * 测试登录辅助：登录接口未落地，测试中按用户直接铸 JWT。
     *
     * @return array<string, string> 请求头（Authorization: Bearer ...）
     */
    protected function authHeaders(array $userAttributes = []): array
    {
        return $this->authHeadersFor(User::factory()->create($userAttributes));
    }

    /**
     * 测试登录辅助：以 ADMIN 角色用户铸 JWT。
     *
     * RBAC 启用后挂 permission 中间件的接口对普通用户 403；
     * 功能测试关注业务行为时统一用 ADMIN 角色跳过页面授权。
     *
     * @return array<string, string> 请求头（Authorization: Bearer ...）
     */
    protected function adminHeaders(): array
    {
        $user = User::factory()->create();
        $this->grantRole($user, 'ADMIN');

        return $this->authHeadersFor($user);
    }

    /**
     * 指定已建用户铸 JWT：需要预建接收人、断言操作人等场景使用。
     *
     * @return array<string, string>
     */
    protected function authHeadersFor(User $user): array
    {
        return [
            'Authorization' => 'Bearer '.JWTAuth::fromUser($user),
        ];
    }

    /**
     * 护城河：只要判定测试连接可能指向真实业务库，立即拒绝运行。
     *
     * 规则来源：后端单元测试规范（laravel版）一、硬性红线 / 1.3 护城河。
     */
    private function guardAgainstBusinessDatabase(): void
    {
        if (config('app.env') !== 'testing') {
            throw new RuntimeException('禁止在非 testing 环境运行测试');
        }

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        // 内存库天然隔离，不存在误伤业务数据的可能
        if ($database === ':memory:') {
            return;
        }

        if ($database === '') {
            throw new RuntimeException('测试数据库名未配置，请检查 .env.testing');
        }

        if (! str_contains($database, 'test')) {
            throw new RuntimeException('测试数据库名必须包含 test，当前为：'.$database);
        }

        $businessDatabase = $this->businessDatabaseFromEnvFile();
        // 库名包含 test 即视为测试库，不把它当「真实业务库」比对：
        // 业务库名不应带 test；本机 .env 若临时指向 critical_care_test 这类测试库，
        // 不应触发护城河的「误连真实库」拦截（命中条件：业务库名 != 测试库名）。
        if ($businessDatabase !== null
            && ! str_contains($businessDatabase, 'test')
            && $database === $businessDatabase) {
            throw new RuntimeException('禁止在真实业务数据库上运行测试：'.$database);
        }
    }

    /**
     * 读取 .env 中的真实业务库名，用于黑名单比对。
     */
    private function businessDatabaseFromEnvFile(): ?string
    {
        $path = base_path('.env');
        if (! is_file($path)) {
            return null;
        }

        $value = null;
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if (str_starts_with($line, 'DB_DATABASE=')) {
                $value = trim(substr($line, strlen('DB_DATABASE=')), " \t\"'");
            }
        }

        return $value === null || $value === '' ? null : $value;
    }
}
