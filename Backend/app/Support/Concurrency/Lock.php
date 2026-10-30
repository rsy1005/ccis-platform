<?php

namespace App\Support\Concurrency;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Support\Cache\CacheKey;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * 并发互斥 / 防重复提交（接口契约：重复动作幂等、重复提交返回 409）。
 *
 * 用法（状态动作类接口：接警、出车、到场、关闭……）：
 *
 *   Lock::run("ems-event:{$eventId}:dispatch", 10, function () use ($eventId) {
 *       // 这里的读写不会与同一业务键的另一次请求并发
 *   });
 *
 * 注意：锁只解决「同时打进来」，不解决「隔一会儿又点一次」。
 * 后者要靠状态机校验（当前状态不允许该动作 → 40002/409），两者不能互相替代。
 */
final class Lock
{
    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     *
     * @throws BusinessException 未拿到锁（同一业务键正在处理）
     */
    public static function run(string $key, int $seconds, Closure $callback): mixed
    {
        $lock = Cache::lock(CacheKey::lock($key), max(1, $seconds));

        if (! $lock->get()) {
            throw new BusinessException(
                '操作正在处理中，请勿重复提交',
                ResponseCode::DUPLICATE_SUBMISSION
            );
        }

        try {
            return $callback();
        } finally {
            // 锁可能已到期自动释放，此时 release 会报错；不能用它盖住业务异常
            try {
                $lock->release();
            } catch (\Throwable) {
                // 忽略：锁已不存在等同于已释放
            }
        }
    }
}
