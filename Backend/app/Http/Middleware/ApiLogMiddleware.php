<?php

namespace App\Http\Middleware;

use App\Support\Context\RequestContext;
use App\Support\Security\SensitiveData;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * API 请求日志（后端代码开发规则手册 二、日志使用场景）。
 *
 * 记录路径、方法、IP、用户、脱敏参数、响应状态与耗时，
 * 用于慢接口排查与流量分析；测试环境不写日志，避免污染断言。
 *
 * 脱敏统一走 SensitiveData，与审计日志共用一套规则，
 * 不允许这里漏一个、那里补一个。
 */
class ApiLogMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = null;
        $failed = false;

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            // 异常也必须留下接口日志，否则失败请求在 api 通道完全不可见
            $failed = true;

            throw $e;
        } finally {
            if (! app()->environment('testing')) {
                Log::channel('api')->info('API请求记录', [
                    'trace_id' => $request->attributes->get('trace_id'),
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'ip' => $request->ip(),
                    'user_id' => RequestContext::userId(),
                    'request' => SensitiveData::redact($request->all()),
                    'response_status' => $response?->getStatusCode() ?? 500,
                    'failed' => $failed,
                    'duration_ms' => round((microtime(true) - $start) * 1000, 2),
                ]);
            }
        }

        return $response;
    }
}
