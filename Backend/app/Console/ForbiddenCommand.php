<?php

namespace App\Console;

use Illuminate\Console\Application;

/**
 * 被项目规则全面封禁的 Artisan 命令。
 *
 * 规则来源：项目根目录 agent.md「四、数据库操作限制（强制）」：
 * 后端不得执行任何迁移、种子及会改动库结构/数据的命令。
 */
final class ForbiddenCommand
{
    /**
     * 一律封禁的命令名（精确匹配）。
     */
    private const NAMES = [
        'migrate',
        'migrate:fresh',
        'migrate:install',
        'migrate:refresh',
        'migrate:reset',
        'migrate:rollback',
        'migrate:status',
        'make:migration',
        'db:seed',
        'db:wipe',
        'schema:dump',
        'schema:load',
    ];

    /**
     * 整族封禁的命令前缀（覆盖第三方包追加的 migrate:* 命令）。
     */
    private const PREFIXES = [
        'migrate:',
    ];

    /**
     * 精确封禁的命令名。
     *
     * @return string[]
     */
    public static function names(): array
    {
        return self::NAMES;
    }

    /**
     * 汇总「固定名单 + 已注册命令中命中规则者」。
     *
     * 这样第三方包注册的 migrate:* 命令也会被替换成封锁命令，
     * 而不是只拦住 Artisan 内置的那几个。
     *
     * @return string[]
     */
    public static function registeredNames(Application $artisan): array
    {
        $names = self::NAMES;

        foreach ($artisan->all() as $command) {
            $name = $command->getName();

            if (is_string($name) && self::matches($name)) {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * 测试专用例外：APP_ENV=testing 且连接为 sqlite 内存库时放行迁移。
     *
     * 依据单元测试规范与数据库操作红线：测试必须使用独立库。
     * sqlite :memory: 只存在于当前进程、进程结束即销毁，与业务库物理隔离，
     * 因此允许 RefreshDatabase 在内存库建表，不会对任何真实库产生写操作。
     */
    public static function allowsInMemoryTesting(): bool
    {
        if (app()->environment() !== 'testing') {
            return false;
        }

        $connection = (string) config('database.default');

        return (string) config("database.connections.{$connection}.driver") === 'sqlite'
            && (string) config("database.connections.{$connection}.database") === ':memory:';
    }

    /**
     * 判断命令名是否命中封禁规则。
     */
    public static function matches(?string $command): bool
    {
        if (! is_string($command) || $command === '') {
            return false;
        }

        $command = strtolower(trim($command));

        if (in_array($command, self::NAMES, true)) {
            return true;
        }

        foreach (self::PREFIXES as $prefix) {
            if (str_starts_with($command, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
