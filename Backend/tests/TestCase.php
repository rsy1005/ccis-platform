<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guardAgainstBusinessDatabase();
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
