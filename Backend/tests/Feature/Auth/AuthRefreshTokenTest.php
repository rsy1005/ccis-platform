<?php

namespace Tests\Feature\Auth;

use App\Models\SysRefreshToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\AuthFixtures;
use Tests\TestCase;

/**
 * 4.1.3 刷新访问令牌。
 *
 * 覆盖：刷新成功换发新令牌、旧刷新令牌立即失效（一次性轮换）、
 * 无效/过期/已撤销令牌返回 401、账号停用时拒绝刷新、写刷新日志。
 */
class AuthRefreshTokenTest extends TestCase
{
    use AuthFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/auth/refresh-token';

    public function test_刷新成功返回新的访问令牌与刷新令牌(): void
    {
        $user = $this->makeLoginUser();
        $plain = $this->issueRefreshToken((int) $user->id);

        $response = $this->postJson(self::URL, ['refreshToken' => $plain]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.expiresIn', 3600)
            ->assertJsonPath('data.refreshExpiresIn', 604800);

        $this->assertNotEmpty($response->json('data.accessToken'));
        $this->assertNotEmpty($response->json('data.refreshToken'));
        $this->assertNotSame($plain, $response->json('data.refreshToken'));
    }

    public function test_旧刷新令牌一次性失效且指向新令牌(): void
    {
        $user = $this->makeLoginUser();
        $plain = $this->issueRefreshToken((int) $user->id);

        $response = $this->postJson(self::URL, ['refreshToken' => $plain])->assertStatus(200);

        $old = SysRefreshToken::query()->where('token_hash', hash('sha256', $plain))->first();
        $new = SysRefreshToken::query()
            ->where('token_hash', hash('sha256', $response->json('data.refreshToken')))
            ->first();

        $this->assertNotNull($old);
        $this->assertNotNull($new);
        $this->assertNotNull($old->revoked_at);
        $this->assertSame((int) $new->id, (int) $old->replaced_by_id);
    }

    public function test_旧刷新令牌不能重复使用(): void
    {
        $user = $this->makeLoginUser();
        $plain = $this->issueRefreshToken((int) $user->id);

        $this->postJson(self::URL, ['refreshToken' => $plain])->assertStatus(200);

        $this->postJson(self::URL, ['refreshToken' => $plain])
            ->assertStatus(401)
            ->assertJsonPath('code', 20004);
    }

    public function test_不存在的刷新令牌返回401(): void
    {
        $this->postJson(self::URL, ['refreshToken' => 'rt_not_exists'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20004);
    }

    public function test_已过期的刷新令牌返回401(): void
    {
        $user = $this->makeLoginUser();
        $plain = 'rt_expired_'.bin2hex(random_bytes(8));

        SysRefreshToken::query()->create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->subMinute(),
            'created_at' => now(),
        ]);

        $this->postJson(self::URL, ['refreshToken' => $plain])
            ->assertStatus(401)
            ->assertJsonPath('code', 20004);
    }

    public function test_账号停用时拒绝刷新(): void
    {
        $user = $this->makeLoginUser(['status' => 'DISABLED']);
        $plain = $this->issueRefreshToken((int) $user->id);

        $this->postJson(self::URL, ['refreshToken' => $plain])
            ->assertStatus(401)
            ->assertJsonPath('code', 20004);
    }

    public function test_刷新令牌缺失返回422(): void
    {
        $this->postJson(self::URL, [])->assertStatus(422)->assertJsonPath('code', 10001);
    }

    public function test_刷新成功写刷新日志失败写失败日志(): void
    {
        $user = $this->makeLoginUser();
        $plain = $this->issueRefreshToken((int) $user->id);

        $this->postJson(self::URL, ['refreshToken' => $plain])->assertStatus(200);

        $this->assertDatabaseHas('sys_login_log', [
            'user_id' => $user->id,
            'event' => 'REFRESH_TOKEN',
            'result' => 'SUCCESS',
        ]);

        $this->postJson(self::URL, ['refreshToken' => 'rt_not_exists'])->assertStatus(401);

        $this->assertDatabaseHas('sys_login_log', [
            'event' => 'REFRESH_TOKEN',
            'result' => 'FAIL',
            'fail_reason' => 'TOKEN_INVALID',
        ]);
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
