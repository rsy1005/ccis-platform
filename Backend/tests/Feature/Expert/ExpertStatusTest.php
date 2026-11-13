<?php

namespace Tests\Feature\Expert;

use App\Models\SysExpert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/experts/{id}/status — 停用 / 恢复专家。
 */
class ExpertStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->putJson('/api/v1/experts/1/status', ['status' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_停用专家同步禁用账号(): void
    {
        $viewer = User::factory()->create();
        [$expert, $account] = $this->expertWithAccount();

        $response = $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/status', ['status' => 0]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', 0)
            ->assertJsonPath('data.account.enabled', false);

        $this->assertDatabaseHas('expert', ['id' => $expert->id, 'status' => 0]);
        $this->assertDatabaseHas('sys_user', ['id' => $account->id, 'status' => 'DISABLED']);
        $this->assertDatabaseHas('expert_operation_log', [
            'expert_id' => $expert->id,
            'action' => '停用专家',
        ]);
    }

    public function test_恢复专家同步启用账号(): void
    {
        $viewer = User::factory()->create();
        [$expert, $account] = $this->expertWithAccount(['status' => 0]);

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/status', ['status' => 1])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.account.enabled', true);

        $this->assertDatabaseHas('sys_user', ['id' => $account->id, 'status' => 'ENABLED']);
    }

    public function test_专家不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/99999999/status', ['status' => 0])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_在册状态非法返回422(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/status', ['status' => 2])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    /**
     * @return array{0: SysExpert, 1: User}
     */
    private function expertWithAccount(array $overrides = []): array
    {
        $expert = $this->createExpert($overrides);
        $account = User::factory()->create(['login_name' => 'expst'.substr(uniqid(), -6)]);
        $expert->sys_user_id = $account->id;
        $expert->save();

        return [$expert, $account];
    }

    private function createExpert(array $overrides = []): SysExpert
    {
        return SysExpert::create(array_merge([
            'name' => '状态测试专家',
            'phone' => '139'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'title' => 'CHIEF',
            'dept' => '急诊科',
            'status' => 1,
            'work_status' => 'FREE',
        ], $overrides));
    }
}
