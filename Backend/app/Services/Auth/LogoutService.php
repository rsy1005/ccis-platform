<?php

namespace App\Services\Auth;

use App\Enums\OperationResult;
use App\Models\User;
use App\Services\Audit\LoginLogService;
use Illuminate\Support\Facades\Auth;

/**
 * 退出登录（接口文档 05 §4.1.2）。
 *
 * 两件事：
 *   1. 当前访问令牌加入黑名单，令牌立即失效（JWT 黑名单）；
 *   2. 该用户尚未撤销的刷新令牌一并失效，避免退出后还能换出新令牌。
 *
 * 不改 sys_user 数据；退出动作写登录日志。
 */
class LogoutService
{
    public function __construct(
        private readonly AuthTokenService $tokenService,
        private readonly LoginLogService $loginLog,
    ) {}

    /**
     * @return array{loggedOut: bool}
     */
    public function logout(User $user): array
    {
        Auth::guard('api')->logout();

        $this->tokenService->revokeAllForUser((int) $user->id);

        $this->loginLog->record('LOGOUT', OperationResult::SUCCESS, (int) $user->id, $user->login_name);

        return ['loggedOut' => true];
    }
}
