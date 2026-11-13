<?php

namespace Tests\Feature\Expert;

use App\Models\SysExpert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/experts/{id} — 专家详情。
 */
class ExpertDetailTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->getJson('/api/v1/experts/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_返回专家详情且无账号时account为空(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $response = $this->actingAs($viewer, 'api')->getJson('/api/v1/experts/'.$expert->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', (string) $expert->id)
            ->assertJsonPath('data.name', $expert->name)
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.workStatus', 'FREE')
            ->assertJsonPath('data.account', null)
            ->assertJsonStructure(['data' => ['id', 'name', 'phone', 'title', 'dept', 'createdAt']]);
    }

    public function test_返回关联账号摘要(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();
        $account = $this->attachAccount($expert, ['login_name' => 'expdetail']);

        $response = $this->actingAs($viewer, 'api')->getJson('/api/v1/experts/'.$expert->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.account.username', 'expdetail')
            ->assertJsonPath('data.account.enabled', true);
        $this->assertNotNull($account->id);
    }

    public function test_专家不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson('/api/v1/experts/99999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    private function createExpert(array $overrides = []): SysExpert
    {
        return SysExpert::create(array_merge([
            'name' => '测试专家',
            'phone' => '139'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'title' => 'CHIEF',
            'dept' => '急诊科',
            'status' => 1,
            'work_status' => 'FREE',
        ], $overrides));
    }

    private function attachAccount(SysExpert $expert, array $overrides = []): User
    {
        $account = User::factory()->create($overrides);
        $expert->sys_user_id = $account->id;
        $expert->save();

        return $account;
    }
}
