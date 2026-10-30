<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

/**
 * 统一认证入口。
 *
 * 本项目没有登录页路由，未认证一律交给统一异常处理器转成
 * Result(20001 / 401)，不做重定向——否则 route('login') 会抛
 * RouteNotFoundException，把 401 变成 500。
 */
class Authenticate extends Middleware
{
    protected function redirectTo(Request $request): ?string
    {
        return null;
    }
}
