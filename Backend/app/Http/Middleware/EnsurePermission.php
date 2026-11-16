<?php

namespace App\Http\Middleware;

use App\Enums\ResponseCode;
use App\Services\Auth\UserPermissionResolver;
use App\Support\Result;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 页面级权限校验（RBAC）。
 *
 * 用法：路由中间件 `permission:system:user`，多个页面码用逗号分隔，
 * 命中任一即放行；ADMIN 角色由 UserPermissionResolver 统一兜底。
 *
 * 必须挂在 auth:api 之后：本中间件只判断权限，不负责识别身份。
 */
class EnsurePermission
{
    public function __construct(private readonly UserPermissionResolver $resolver) {}

    public function handle(Request $request, Closure $next, string ...$codes): Response
    {
        $user = $request->user();

        if ($user === null) {
            return Result::error(ResponseCode::UNAUTHORIZED);
        }

        if (! $this->resolver->hasAny($user, $codes)) {
            return Result::error(ResponseCode::FORBIDDEN);
        }

        return $next($request);
    }
}
