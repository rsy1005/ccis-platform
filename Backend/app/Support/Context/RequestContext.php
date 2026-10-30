<?php

namespace App\Support\Context;

use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * 当前请求/任务上下文。
 *
 * 存在的理由：审计日志、异常日志、队列任务都需要 trace_id / 操作人 / 来源 IP，
 * 但这些值不该在 Service 的每个方法签名里层层传递，也不该到处 request()->...
 * （队列任务里根本没有 Request）。
 *
 * 只在当前进程内有效；队列任务用 BaseJob 的 traceId 显式恢复。
 */
final class RequestContext
{
    private static ?string $traceId = null;

    public static function setTraceId(?string $traceId): void
    {
        $traceId = trim((string) $traceId);
        self::$traceId = $traceId === '' ? null : $traceId;
    }

    public static function traceId(): ?string
    {
        if (self::$traceId !== null) {
            return self::$traceId;
        }

        if (! app()->bound('request')) {
            return null;
        }

        $traceId = request()->attributes->get('trace_id');

        return is_string($traceId) && $traceId !== '' ? $traceId : null;
    }

    /**
     * 当前登录用户 ID。未登录、令牌无效或队列任务中返回 null。
     */
    public static function userId(): ?int
    {
        try {
            $id = Auth::guard('api')->id();
        } catch (Throwable) {
            return null;
        }

        return $id === null ? null : (int) $id;
    }

    /**
     * 当前登录名（审计留快照，不依赖后续人员表变更）。
     */
    public static function username(): ?string
    {
        try {
            $user = Auth::guard('api')->user();
        } catch (Throwable) {
            return null;
        }

        if ($user === null) {
            return null;
        }

        $name = $user->login_name ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    public static function ip(): ?string
    {
        if (! app()->bound('request')) {
            return null;
        }

        return request()->ip();
    }

    public static function userAgent(): ?string
    {
        if (! app()->bound('request')) {
            return null;
        }

        return mb_substr((string) request()->userAgent(), 0, 300) ?: null;
    }

    public static function method(): ?string
    {
        if (! app()->bound('request')) {
            return null;
        }

        return request()->method();
    }

    public static function path(): ?string
    {
        if (! app()->bound('request')) {
            return null;
        }

        return mb_substr(request()->path(), 0, 200);
    }

    /**
     * 从框架入口到当前时刻的耗时（毫秒），用于接口审计。
     */
    public static function durationMs(): ?int
    {
        if (! defined('LARAVEL_START')) {
            return null;
        }

        return (int) round((microtime(true) - LARAVEL_START) * 1000);
    }

    public static function reset(): void
    {
        self::$traceId = null;
    }
}
