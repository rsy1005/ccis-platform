<?php

namespace Tests\Feature\Expert;

use App\Models\SysExpert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * DELETE /api/v1/experts/{id} — 删除专家（同步软删除账号）。
 */
class ExpertDeleteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->deleteJson('/api/v1/experts/1')->assertStatus(401)->assertJsonPath('code', 20001);
    }

    public function test_删除专家并软删除账号(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();
        $account = User::factory()->create(['login_name' => 'expdel01']);
        $expert->sys_user_id = $account->id;
        $expert->save();

        $this->actingAs($viewer, 'api')
            ->deleteJson('/api/v1/experts/'.$expert->id)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '删除成功');

        $this->assertSoftDeleted('expert', ['id' => $expert->id]);
        $this->assertSoftDeleted('sys_user', ['id' => $account->id]);
        $this->assertDatabaseHas('expert_operation_log', [
            'expert_id' => $expert->id,
            'action' => '删除专家',
            'detail' => '删除账号 expdel01',
        ]);
    }

    public function test_删除不存在专家返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->deleteJson('/api/v1/experts/99999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_删除后不再出现在详情(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $this->actingAs($viewer, 'api')->deleteJson('/api/v1/experts/'.$expert->id)->assertStatus(200);

        $this->actingAs($viewer, 'api')
            ->getJson('/api/v1/experts/'.$expert->id)
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    private function createExpert(array $overrides = []): SysExpert
    {
        return SysExpert::create(array_merge([
            'name' => '待删除专家',
            'phone' => '139'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'title' => 'CHIEF',
            'dept' => '急诊科',
            'status' => 1,
            'work_status' => 'FREE',
        ], $overrides));
    }
}
