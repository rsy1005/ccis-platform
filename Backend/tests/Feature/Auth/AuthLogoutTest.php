<?php

namespace Tests\Feature\Auth;

use App\Models\SysRefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\AuthFixtures;
use Tests\TestCase;

/**
 * 4.1.2 退出登录。
 *
 * 覆盖：未登录 401、退出成功后访问令牌失效、刷新令牌被撤销、写登录日志。
 */
class AuthLogoutTest extends TestCase
{
    use AuthFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/auth/logout';

    public function test_未登录退出返回401(): void
    {
        $this->postJson(self::URL)->assertStatus(401)->assertJsonPath('code', 20001);
    }

    public function test_退出成功返回已退出标记并写登录日志(): void
    {
        $user = $this->makeLoginUser();

        $this->postJson(self::URL, [], ['Authorization' => 'Bearer '.$this->issueToken($user)])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.loggedOut', true);

        $this->assertDatabaseHas('sys_login_log', [
            'user_id' => $user->id,
            'event' => 'LOGOUT',
            'result' => 'SUCCESS',
        ]);
    }

    public function test_退出后刷新令牌被撤销(): void
    {
        $user = $this->makeLoginUser();
        $plain = $this->issueRefreshToken((int) $user->id);

        $this->postJson(self::URL, [], ['Authorization' => 'Bearer '.$this->issueToken($user)])
            ->assertStatus(200);

        $record = SysRefreshToken::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($record);
        $this->assertNotNull($record->revoked_at);
        $this->assertSame(hash('sha256', $plain), $record->token_hash);
    }

    public function test_退出后原访问令牌立即失效(): void
    {
        $user = $this->makeLoginUser();
        $token = $this->issueToken($user);

        $this->postJson(self::URL, [], ['Authorization' => 'Bearer '.$token])->assertStatus(200);

        // 用同一令牌再访问需要鉴权的接口，应因令牌已失效而被拒
        $this->getJson('/api/v1/consultations', ['Authorization' => 'Bearer '.$token])
            ->assertStatus(401);
    }

    /**
     * 签发访问令牌（模拟登录成功后的令牌）。
     */
    private function issueToken(User $user): string
    {
        return auth('api')->login($user);
    }

    /**
     * 落一条刷新令牌并返回明文。
     */
    private function issueRefreshToken(int $userId): string
    {
        $plain = 'rt_test_'.bin2hex(random_bytes(16));

        SysRefreshToken::query()->create([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
        ]);

        return $plain;
    }
}
