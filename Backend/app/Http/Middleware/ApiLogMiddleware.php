<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * API 请求日志（后端代码开发规则手册 二、日志使用场景）。
 *
 * 记录请求路径、方法、IP、用户、脱敏参数、响应状态与耗时，
 * 用于慢接口排查与流量分析；测试环境不写日志，避免污染断言。
 */
class ApiLogMiddleware
{
    /** 禁止落日志的敏感字段 */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'credential',
        'authorization',
        'secret',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        if (app()->environment('testing')) {
            return $response;
        }

        Log::channel('api')->info('API请求记录', [
            'trace_id' => $request->attributes->get('trace_id'),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'user_id' => $request->user()?->id,
            'request' => $this->sanitize($request->all()),
            'response_status' => $response->getStatusCode(),
            'duration_ms' => round((microtime(true) - $start) * 1000, 2),
        ]);

        return $response;
    }

    /**
     * 递归脱敏，避免密码、令牌、凭据进入日志。
     */
    private function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                $data[$key] = '***';
            } elseif (is_array($value)) {
                $data[$key] = $this->sanitize($value);
            }
        }

        return $data;
    }
}
