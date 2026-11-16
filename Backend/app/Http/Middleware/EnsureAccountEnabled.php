<?php

namespace App\Http\Middleware;

use App\Enums\ResponseCode;
use App\Support\Result;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 账号状态闸门（sys_user.status：ENABLED / DISABLED，停用即踢下线）。
 *
 * 必须挂在 auth 之后：JWT 只能证明令牌有效，不能证明账号当前仍可用。
 * 令牌未过期但账号已被停用时，这里按业务码 20006 / HTTP 403 拒绝。
 */
class EnsureAccountEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $this->isEnabled($user)) {
            return Result::error(ResponseCode::ACCOUNT_DISABLED);
        }

        return $next($request);
    }

    private function isEnabled(object $user): bool
    {
        // 状态字段缺失按不可用处理：鉴权闸门必须 fail-closed，
        // 不能因模型字段遗漏把停用账号放进来。
        if (! isset($user->status)) {
            return false;
        }

        return $user->status === 'ENABLED';
    }
}
