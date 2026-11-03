<?php

namespace App\Services\Auth;

use App\Enums\OperationResult;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Services\Audit\LoginLogService;
use Illuminate\Support\Facades\Hash;

/**
 * 登录（接口文档 05 §4.1.1）。
 *
 * 成功与失败都写登录日志（sys_login_log）：
 * 失败原因区分 USER_NOT_FOUND / PASSWORD_ERROR / ACCOUNT_DISABLED，
 * 但对外一律返回同一提示，避免被用来枚举登录名。
 */
class LoginService
{
    public function __construct(
        private readonly AuthTokenService $tokenService,
        private readonly AuthUserPresenter $presenter,
        private readonly LoginLogService $loginLog,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function login(string $loginName, string $password): array
    {
        $user = User::query()->where('login_name', $loginName)->first();

        if ($user === null) {
            $this->loginLog->record('LOGIN', OperationResult::FAIL, null, $loginName, 'USER_NOT_FOUND');

            throw $this->invalidCredential();
        }

        if (! $this->verifyPassword($password, (string) $user->password_hash)) {
            $this->loginLog->record('LOGIN', OperationResult::FAIL, (int) $user->id, $loginName, 'PASSWORD_ERROR');

            throw $this->invalidCredential();
        }

        if ($user->status !== 'ENABLED') {
            $this->loginLog->record('LOGIN', OperationResult::FAIL, (int) $user->id, $loginName, 'ACCOUNT_DISABLED');

            throw new BusinessException(
                '账号已停用，请联系管理员',
                ResponseCode::ACCOUNT_DISABLED,
                null,
                403,
            );
        }

        $tokens = $this->tokenService->issue($user);

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->loginLog->record('LOGIN', OperationResult::SUCCESS, (int) $user->id, $loginName);

        return [
            'accessToken' => $tokens['accessToken'],
            'refreshToken' => $tokens['refreshToken'],
            'expiresIn' => $tokens['expiresIn'],
            'user' => $this->presenter->present($user),
        ];
    }

    /**
     * 登录名不存在与密码错误返回同一提示，避免暴露账号是否存在。
     */
    private function invalidCredential(): BusinessException
    {
        return new BusinessException(
            '登录名或密码错误',
            ResponseCode::PASSWORD_ERROR,
            null,
            401,
        );
    }

    /**
     * 校验密码哈希。
     *
     * sys_user.password_hash 允许 bcrypt 或 argon2：框架默认 bcrypt 驱动遇到
     * 非 bcrypt 哈希会直接抛异常，这里按前缀分流，argon2 走 PHP 原生校验。
     */
    private function verifyPassword(string $plain, string $hash): bool
    {
        if (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$') || str_starts_with($hash, '$2b$')) {
            return Hash::check($plain, $hash);
        }

        return password_verify($plain, $hash);
    }
}
