<?php

namespace App\Http\Middleware;

use App\Support\Context\RequestContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * 链路追踪（后端代码开发规则手册 五、TraceIdMiddleware）。
 *
 * trace_id 同时写入三处，缺一处链路就断了：
 *   1. 请求属性：Result 回传给调用方；
 *   2. 日志上下文：业务/异常/接口日志都带同一个号；
 *   3. 响应头 X-Request-Id：前端报障时可直接把号贴过来。
 *
 * 允许上游透传 X-Request-Id（跨服务串联），但必须过格式校验，
 * 否则等于把任意字符串塞进日志。
 */
class TraceIdMiddleware
{
    /** 8~64 位，只允许字母数字与 . _ -，杜绝换行与控制字符 */
    private const TRACE_ID_PATTERN = '/^[A-Za-z0-9._-]{8,64}$/';

    public function handle(Request $request, Closure $next): Response
    {
        $traceId = $this->resolveTraceId($request);

        $request->attributes->set('trace_id', $traceId);
        RequestContext::setTraceId($traceId);

        Log::withContext([
            'trace_id' => $traceId,
        ]);

        $response = $next($request);

        $response->headers->set('X-Request-Id', $traceId);

        return $response;
    }

    private function resolveTraceId(Request $request): string
    {
        $incoming = trim((string) $request->header('X-Request-Id', ''));

        if ($incoming !== '' && preg_match(self::TRACE_ID_PATTERN, $incoming) === 1) {
            return $incoming;
        }

        return (string) Str::uuid();
    }
}
