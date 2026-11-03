<?php

namespace App\Services\Auth;

use App\Enums\OperationResult;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Services\Audit\LoginLogService;

/**
 * 刷新访问令牌（接口文档 05 §4.1.3）。
 *
 * 刷新令牌一次性轮换：旧令牌立即失效，新旧令牌成对替换，
 * 旧记录 replaced_by_id 指向新记录，便于排查令牌盗用。
 */
class RefreshTokenService
{
    public function __construct(
        private readonly AuthTokenService $tokenService,
        private readonly LoginLogService $loginLog,
    ) {}

    /**
     * @return array{accessToken: string, refreshToken: string, expiresIn: int, refreshExpiresIn: int}
     */
    public function refresh(string $plainToken): array
    {
        $current = $this->tokenService->findUsable($plainToken);

        if ($current === null) {
            $this->loginLog->record('REFRESH_TOKEN', OperationResult::FAIL, null, null, 'TOKEN_INVALID');

            throw new BusinessException(
                '刷新令牌无效或已过期，请重新登录',
                ResponseCode::LOGIN_EXPIRED,
                null,
                401,
            );
        }

        $user = User::query()->find($current->user_id);

        if ($user === null || $user->status !== 'ENABLED') {
            $this->loginLog->record('REFRESH_TOKEN', OperationResult::FAIL, (int) $current->user_id, null, 'TOKEN_INVALID');

            throw new BusinessException(
                '刷新令牌无效或已过期，请重新登录',
                ResponseCode::LOGIN_EXPIRED,
                null,
                401,
            );
        }

        $tokens = $this->tokenService->rotate($current, $user);

        $this->loginLog->record('REFRESH_TOKEN', OperationResult::SUCCESS, (int) $user->id, $user->login_name);

        return $tokens;
    }
}
