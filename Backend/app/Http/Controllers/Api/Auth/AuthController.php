<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Models\User;
use App\Services\Auth\LoginService;
use App\Services\Auth\LogoutService;
use App\Services\Auth\RefreshTokenService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 登录认证（接口文档 05 §4.1）。
 *
 * 三个接口都是写操作，各自独立成 Service；Controller 只做收参 → 调 Service → 返回。
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly LoginService $loginService,
        private readonly LogoutService $logoutService,
        private readonly RefreshTokenService $refreshTokenService,
    ) {}

    /**
     * 4.1.1 登录。
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $data = $this->loginService->login(
            (string) $request->validated('loginName'),
            (string) $request->validated('password'),
        );

        return Result::success('登录成功', $data);
    }

    /**
     * 4.1.2 退出登录。
     */
    public function destroy(): JsonResponse
    {
        /** @var User $user */
        $user = request()->user();

        return Result::success('退出成功', $this->logoutService->logout($user));
    }

    /**
     * 4.1.3 刷新访问令牌。
     */
    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $data = $this->refreshTokenService->refresh((string) $request->validated('refreshToken'));

        return Result::success('刷新成功', $data);
    }
}
