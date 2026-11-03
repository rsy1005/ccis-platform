<?php

namespace Tests\Feature\Auth;

use App\Models\SysRefreshToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\AuthFixtures;
use Tests\TestCase;

/**
 * 4.1.1 登录。
 *
 * 覆盖：登录成功返回令牌与用户摘要、密码错误、登录名不存在、
 * 账号停用、参数缺失、登录日志落库、刷新令牌只存哈希。
 */
class AuthLoginTest extends TestCase
{
    use AuthFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/auth/login';

    public function test_登录成功返回访问令牌刷新令牌与用户摘要(): void
    {
        $user = $this->makeLoginUser(['name' => '张三', 'occupation' => 'DOCTOR', 'job_title' => '主治医师']);

        $response = $this->postJson(self::URL, [
            'loginName' => $user->login_name,
            'password' => 'Passw0rd@2026',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', (string) $user->id)
            ->assertJsonPath('data.user.loginName', $user->login_name)
            ->assertJsonPath('data.user.name', '张三')
            ->assertJsonPath('data.user.occupation', 'DOCTOR')
            ->assertJsonPath('data.user.jobTitle', '主治医师')
            ->assertJsonPath('data.user.roles', []);

        $this->assertNotEmpty($response->json('data.accessToken'));
        $this->assertNotEmpty($response->json('data.refreshToken'));
        $this->assertSame(3600, $response->json('data.expiresIn'));
    }

    public function test_登录成功返回角色列表(): void
    {
        $user = $this->makeLoginUser();
        $roleId = $this->makeRole('EMERGENCY_DOCTOR', '急诊医生', 30);
        $this->bindRole((int) $user->id, $roleId);

        $this->postJson(self::URL, [
            'loginName' => $user->login_name,
            'password' => 'Passw0rd@2026',
        ])->assertStatus(200)
            ->assertJsonPath('data.user.roles.0.id', (string) $roleId)
            ->assertJsonPath('data.user.roles.0.code', 'EMERGENCY_DOCTOR')
            ->assertJsonPath('data.user.roles.0.name', '急诊医生');
    }

    public function test_密码错误返回401且不暴露账号是否存在(): void
    {
        $user = $this->makeLoginUser();

        $wrongPassword = $this->postJson(self::URL, [
            'loginName' => $user->login_name,
            'password' => 'wrong-password',
        ]);

        $notFound = $this->postJson(self::URL, [
            'loginName' => 'no-such-user',
            'password' => 'wrong-password',
        ]);

        $wrongPassword->assertStatus(401)->assertJsonPath('code', 20008);
        $notFound->assertStatus(401)
            ->assertJsonPath('code', 20008)
            ->assertJsonPath('msg', $wrongPassword->json('msg'));
    }

    public function test_账号停用返回403(): void
    {
        $user = $this->makeLoginUser(['status' => 'DISABLED']);

        $this->postJson(self::URL, [
            'loginName' => $user->login_name,
            'password' => 'Passw0rd@2026',
        ])->assertStatus(403)->assertJsonPath('code', 20006);
    }

    public function test_登录名或密码缺失返回422(): void
    {
        $this->postJson(self::URL, [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        $this->postJson(self::URL, ['loginName' => 'someone'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_登录成功写登录日志并更新最后登录时间(): void
    {
        $user = $this->makeLoginUser();

        $this->postJson(self::URL, [
            'loginName' => $user->login_name,
            'password' => 'Passw0rd@2026',
        ])->assertStatus(200);

        $this->assertDatabaseHas('sys_login_log', [
            'user_id' => $user->id,
            'login_name' => $user->login_name,
            'event' => 'LOGIN',
            'result' => 'SUCCESS',
        ]);

        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_登录失败写失败日志并记录失败原因(): void
    {
        $user = $this->makeLoginUser();

        $this->postJson(self::URL, [
            'loginName' => $user->login_name,
            'password' => 'wrong-password',
        ])->assertStatus(401);

        $this->assertDatabaseHas('sys_login_log', [
            'user_id' => $user->id,
            'event' => 'LOGIN',
            'result' => 'FAIL',
            'fail_reason' => 'PASSWORD_ERROR',
        ]);
    }

    public function test_刷新令牌只落哈希不落明文(): void
    {
        $user = $this->makeLoginUser();

        $response = $this->postJson(self::URL, [
            'loginName' => $user->login_name,
            'password' => 'Passw0rd@2026',
        ])->assertStatus(200);

        $plain = $response->json('data.refreshToken');

        $record = SysRefreshToken::query()->where('user_id', $user->id)->first();

        $this->assertNotNull($record);
        $this->assertNotSame($plain, $record->token_hash);
        $this->assertSame(hash('sha256', $plain), $record->token_hash);
        $this->assertNull($record->revoked_at);
    }

    public function test_登录响应不返回密码哈希(): void
    {
        $user = $this->makeLoginUser();

        $response = $this->postJson(self::URL, [
            'loginName' => $user->login_name,
            'password' => 'Passw0rd@2026',
        ])->assertStatus(200);

        $this->assertArrayNotHasKey('passwordHash', $response->json('data.user'));
        $this->assertArrayNotHasKey('password_hash', $response->json('data.user'));
    }
}
