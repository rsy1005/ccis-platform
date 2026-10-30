<?php

namespace App\Support\Cache;

/**
 * 缓存键规范（后端代码开发规则手册 三、缓存规范）。
 *
 * 约定：`eccis:{域}:{实体}:{标识}[:{维度}]`
 *   - 键必须能看出归属，禁止 "user_1" 这种裸键；
 *   - 同一份数据只有一个键构造入口，避免读写用不同键导致脏缓存；
 *   - 变更时按同一入口 forget。
 */
final class CacheKey
{
    private const PREFIX = 'eccis';

    /**
     * 拼装缓存键，自动丢弃空段。
     */
    public static function make(string ...$parts): string
    {
        $segments = [self::PREFIX];

        foreach ($parts as $part) {
            $part = trim((string) $part);

            if ($part !== '') {
                $segments[] = $part;
            }
        }

        return implode(':', $segments);
    }

    /**
     * 字典数据（枚举、平台字典）。
     */
    public static function dict(string $type): string
    {
        return self::make('dict', $type);
    }

    /**
     * 系统参数，按 group 缓存。
     */
    public static function setting(string $group): string
    {
        return self::make('setting', $group);
    }

    /**
     * 用户权限（角色 + 页面权限码）。
     */
    public static function permission(int|string $userId): string
    {
        return self::make('permission', 'user', (string) $userId);
    }

    /**
     * 单条业务实体。
     */
    public static function entity(string $table, int|string $id): string
    {
        return self::make('entity', $table, (string) $id);
    }

    /**
     * 统计类聚合结果（可按机构/科室/时间窗分维度）。
     */
    public static function statistics(string $name, string ...$scope): string
    {
        return self::make('statistics', $name, ...$scope);
    }

    /**
     * 防重复提交/并发互斥锁，配合 App\Support\Concurrency\Lock 使用。
     */
    public static function lock(string $key): string
    {
        return self::make('lock', $key);
    }
}
