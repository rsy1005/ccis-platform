<?php

namespace App\Services\Auth;

use App\Models\SysRefreshToken;
use App\Models\User;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 令牌签发与轮换（接口文档 05 §4.1）。
 *
 * 两类令牌：
 *   - 访问令牌：JWT，由 php-open-source-saver/jwt-auth 签发，
 *     有效期取 config('security.access_token_minutes')；
 *   - 刷新令牌：不可猜的随机串（rt_ 前缀 + 32 位十六进制），
 *     库里只存 sha256 哈希，明文仅在签发时返回一次。
 *
 * 刷新令牌一次性轮换：换发时旧令牌置 revoked_at，并指向替换它的新令牌。
 */
class AuthTokenService
{
    /** 刷新令牌明文前缀，便于前端识别令牌类型 */
    private const REFRESH_PREFIX = 'rt_';

    /**
     * 首次签发：访问令牌 + 刷新令牌。
     *
     * @return array{accessToken: string, refreshToken: string, expiresIn: int, refreshExpiresIn: int}
     */
    public function issue(User $user): array
    {
        $refresh = $this->createRefreshToken($user);

        return [
            'accessToken' => Auth::guard('api')->login($user),
            'refreshToken' => $refresh['plain'],
            'expiresIn' => $this->accessTokenExpiresIn(),
            'refreshExpiresIn' => $this->refreshTokenExpiresIn(),
        ];
    }

    /**
     * 轮换：旧刷新令牌立即失效，同时签发新的一对令牌。
     *
     * @return array{accessToken: string, refreshToken: string, expiresIn: int, refreshExpiresIn: int}
     */
    public function rotate(SysRefreshToken $current, User $user): array
    {
        return DB::transaction(function () use ($current, $user) {
            $refresh = $this->createRefreshToken($user);

            $current->forceFill([
                'revoked_at' => now(),
                'replaced_by_id' => $refresh['record']->id,
            ])->save();

            return [
                'accessToken' => Auth::guard('api')->login($user),
                'refreshToken' => $refresh['plain'],
                'expiresIn' => $this->accessTokenExpiresIn(),
                'refreshExpiresIn' => $this->refreshTokenExpiresIn(),
            ];
        });
    }

    /**
     * 取当前可用的刷新令牌：存在、未撤销、未过期。
     */
    public function findUsable(string $plain): ?SysRefreshToken
    {
        return SysRefreshToken::query()
            ->where('token_hash', $this->hash($plain))
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * 撤销某用户全部未撤销的刷新令牌（退出登录、停用账号、重置密码时调用）。
     */
    public function revokeAllForUser(int $userId): void
    {
        SysRefreshToken::query()
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    /**
     * 访问令牌有效期（秒）。
     */
    public function accessTokenExpiresIn(): int
    {
        return (int) config('security.access_token_minutes') * 60;
    }

    /**
     * 刷新令牌有效期（秒）。
     */
    public function refreshTokenExpiresIn(): int
    {
        return (int) config('security.refresh_token_ttl');
    }

    /**
     * 刷新令牌只存哈希，不存明文。
     */
    public function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /**
     * 落库一条新的刷新令牌。
     *
     * @return array{plain: string, record: SysRefreshToken}
     */
    private function createRefreshToken(User $user): array
    {
        $plain = self::REFRESH_PREFIX.Str::random(32);

        $record = SysRefreshToken::query()->create([
            'user_id' => (int) $user->id,
            'token_hash' => $this->hash($plain),
            'expires_at' => now()->addSeconds($this->refreshTokenExpiresIn()),
            'created_ip' => RequestContext::ip(),
            'user_agent' => RequestContext::userAgent(),
            'created_at' => now(),
        ]);

        return ['plain' => $plain, 'record' => $record];
    }
}
