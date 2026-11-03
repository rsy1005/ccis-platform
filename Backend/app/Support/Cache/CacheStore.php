<?php

namespace App\Support\Cache;

use App\Enums\ResponseCode;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 缓存读写统一入口（失败即降级，不让缓存问题变成接口故障）。
 *
 * 规则来源：后端代码开发规则手册「缓存规范」、《Redis 引入方案 V1.0》§6.4：
 * 系统可用性不依赖 Redis —— 缓存全 miss 时直接回源数据库，统计接口变慢但正确；
 * 捕获到的连接异常只记一次日志，不向调用方抛出。
 *
 * 用法：
 *
 *   $stats = CacheStore::remember(
 *       CacheKey::statistics('warning-overview', $orgId, $deptId),
 *       CacheTtl::THIRTY_SECONDS,
 *       fn () => $this->queryOverview($orgId, $deptId)
 *   );
 *
 *   // 写操作后主动失效，TTL 只作兜底
 *   CacheStore::forget(CacheKey::statistics('warning-overview', $orgId, $deptId));
 *
 * 注意：本类只负责「缓存」这一层。锁与幂等键（Redis 的 SET NX）是有互斥语义的，
 * 不能降级成「拿不到锁就放行」，那些场景直接用 Lock / 幂等中间件，不要走这里。
 */
final class CacheStore
{
    /**
     * 本次进程是否已记录过失败。
     *
     * Redis 整体不可用时每个请求都会失败，逐条落日志会把 exception 通道刷满，
     * 所以每个进程只记第一条；健康状态以 redis:health 命令为准。
     */
    private static bool $failureReported = false;

    /**
     * 未命中标记。用对象而不是 null，逻辑上更明确；
     * 缓存值为 null 时仍会回源一次，与框架 Cache::remember 的行为一致。
     */
    private static ?object $miss = null;

    /**
     * 读缓存，未命中返回 $default。
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            return Cache::get($key, $default);
        } catch (Throwable $e) {
            self::report($e, 'get', $key);

            return $default;
        }
    }

    /**
     * 读缓存，未命中则执行 $callback 回源，并把结果写回缓存。
     *
     * 回源异常照常抛出（那是业务/数据库问题，不能被缓存层吞掉）。
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $key, int $ttl, Closure $callback): mixed
    {
        $hit = self::get($key, self::miss());

        if ($hit !== self::miss()) {
            return $hit;
        }

        $value = $callback();

        self::put($key, $value, $ttl);

        return $value;
    }

    /**
     * 写缓存，失败返回 false（调用方无需处理，写不进去最多下次回源）。
     */
    public static function put(string $key, mixed $value, int $ttl): bool
    {
        try {
            // 禁止永久缓存：TTL 至少 1 秒
            return (bool) Cache::put($key, $value, max(1, $ttl));
        } catch (Throwable $e) {
            self::report($e, 'put', $key);

            return false;
        }
    }

    /**
     * 删除缓存（写操作后主动失效用），不存在或无缓存服务时静默通过。
     */
    public static function forget(string ...$keys): void
    {
        foreach ($keys as $key) {
            try {
                Cache::forget($key);
            } catch (Throwable $e) {
                self::report($e, 'forget', $key);
            }
        }
    }

    /**
     * 原子自增（登录失败计数等）。失败返回 null，由调用方按「不计次」处理。
     */
    public static function increment(string $key, int $ttl, int $step = 1): ?int
    {
        try {
            // INCR 只在键不存在时创建、且不继承过期时间；先 add 占位，
            // 否则一次失败登录就会留下一个永不过期的计数器。
            Cache::add($key, 0, max(1, $ttl));

            $value = Cache::increment($key, $step);

            return is_int($value) ? $value : null;
        } catch (Throwable $e) {
            self::report($e, 'increment', $key);

            return null;
        }
    }

    /**
     * 取「键不存在」标记。
     */
    private static function miss(): object
    {
        return self::$miss ??= new \stdClass;
    }

    /**
     * 记录缓存故障（每个进程只记第一条）。
     */
    private static function report(Throwable $e, string $action, string $key): void
    {
        if (self::$failureReported) {
            return;
        }

        self::$failureReported = true;

        Log::channel('exception')->error('缓存不可用，已降级回源', [
            'action' => $action,
            'key' => $key,
            'code' => ResponseCode::REDIS_CONNECTION_FAILED->value,
            'message' => $e->getMessage(),
        ]);
    }
}
