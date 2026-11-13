<?php

namespace Tests\Feature\Expert;

use App\Models\SysExpert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/experts/{id}/account/status — 启用 / 禁用登录账号。
 */
class ExpertAccountStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->putJson('/api/v1/experts/1/account/status', ['enabled' => false])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_禁用登录账号(): void
    {
        $viewer = User::factory()->create();
        [$expert, $account] = $this->expertWithAccount();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/account/status', ['enabled' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.account.enabled', false);

        $this->assertDatabaseHas('sys_user', ['id' => $account->id, 'status' => 'DISABLED']);
        $this->assertDatabaseHas('expert_operation_log', [
            'expert_id' => $expert->id,
            'action' => '禁用账号',
        ]);
    }

    public function test_启用登录账号(): void
    {
        $viewer = User::factory()->create();
        [$expert, $account] = $this->expertWithAccount(['status' => 'DISABLED']);

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/account/status', ['enabled' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.account.enabled', true);

        $this->assertDatabaseHas('sys_user', ['id' => $account->id, 'status' => 'ENABLED']);
    }

    public function test_无登录账号返回404(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/account/status', ['enabled' => false])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_缺少启用标识返回422(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/account/status', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    /**
     * @return array{0: SysExpert, 1: User}
     */
    private function expertWithAccount(array $accountOverrides = []): array
    {
        $expert = $this->createExpert();
        $account = User::factory()->create(array_merge([
            'login_name' => 'expacct'.substr(uniqid(), -6),
        ], $accountOverrides));
        $expert->sys_user_id = $account->id;
        $expert->save();

        return [$expert, $account];
    }

    private function createExpert(): SysExpert
    {
        return SysExpert::create([
            'name' => '账号状态专家',
            'phone' => '139'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'title' => 'NURSE_PRACTITIONER',
            'dept' => '急诊科',
            'status' => 1,
            'work_status' => 'FREE',
        ]);
    }
}
