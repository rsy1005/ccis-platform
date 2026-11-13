<?php

namespace Tests\Feature\Expert;

use App\Models\SysExpert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * PUT /api/v1/experts/{id}/password — 重置登录密码。
 */
class ExpertPasswordTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->putJson('/api/v1/experts/1/password', ['password' => 'Passw0rd@2026'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_重置密码成功(): void
    {
        $viewer = User::factory()->create();
        [$expert, $account] = $this->expertWithAccount();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/password', ['password' => 'NewPassw0rd@2026'])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '密码已重置');

        $account->refresh();
        $this->assertTrue(Hash::check('NewPassw0rd@2026', $account->password_hash));
        $this->assertFalse(Hash::check('OldPassw0rd@2026', $account->password_hash));

        $this->assertDatabaseHas('expert_operation_log', [
            'expert_id' => $expert->id,
            'action' => '重置密码',
        ]);
    }

    public function test_无登录账号返回404(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/password', ['password' => 'Passw0rd@2026'])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_密码长度不足返回422(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/password', ['password' => '123'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    /**
     * @return array{0: SysExpert, 1: User}
     */
    private function expertWithAccount(): array
    {
        $expert = $this->createExpert();
        $account = User::factory()->create([
            'login_name' => 'exppwd'.substr(uniqid(), -6),
            'password_hash' => password_hash('OldPassw0rd@2026', PASSWORD_BCRYPT),
        ]);
        $expert->sys_user_id = $account->id;
        $expert->save();

        return [$expert, $account];
    }

    private function createExpert(): SysExpert
    {
        return SysExpert::create([
            'name' => '密码测试专家',
            'phone' => '139'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'title' => 'CHIEF',
            'dept' => '急诊科',
            'status' => 1,
            'work_status' => 'FREE',
        ]);
    }
}
