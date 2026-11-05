<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * PUT /api/v1/users/{userId}/password — 重置密码。
 */
class UserResetPasswordTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/users';

    public function test_未登录返回401(): void
    {
        $this->putJson(self::URL.'/1/password', ['newPassword' => 'NewPass123'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_newPassword必填(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$target->id.'/password', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_密码最少8位(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$target->id.'/password', ['newPassword' => '123'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_用户不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/999999/password', ['newPassword' => 'NewPass123'])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_重置密码成功(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$target->id.'/password', ['newPassword' => 'NewPassword@2026']);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '密码重置成功');

        // 验证密码被正确更新
        $this->assertTrue(Hash::check('NewPassword@2026', $target->fresh()->password_hash));
    }
}
