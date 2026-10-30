<?php

namespace App\Http\Middleware;

use App\Enums\ResponseCode;
use App\Support\Result;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 内部服务鉴权（接口文档总览 §2：/internal/v1 使用 X-Service-Token）。
 *
 * 只用于服务间调用，不对前端开放。三条硬约束：
 *   1. 未配置令牌时不放行——空令牌不是「免鉴权」，而是没开通；
 *   2. 比较用 hash_equals，避免按字符提前返回带来的时序差异；
 *   3. 失败只回「凭据无效」，不回显期望值或任何配置细节。
 */
class InternalServiceAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('project.internal.token');

        if ($expected === '') {
            return Result::error(
                ResponseCode::MAINTENANCE,
                '内部服务未开通',
                null,
                503
            );
        }

        $provided = (string) $request->header('X-Service-Token', '');

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return Result::error(ResponseCode::UNAUTHORIZED, '内部服务凭据无效');
        }

        return $next($request);
    }
}
