<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * 为每个请求生成唯一 TraceId（后端代码开发规则手册 五、异常处理与报错规范）。
 *
 * trace_id 同时写入请求属性与日志上下文：
 *   - 请求属性供 Result 回传给调用方；
 *   - 日志上下文让同一请求的业务日志、异常日志、接口日志可串联。
 */
class TraceIdMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $traceId = (string) Str::uuid();

        $request->attributes->set('trace_id', $traceId);

        Log::withContext([
            'trace_id' => $traceId,
        ]);

        return $next($request);
    }
}
