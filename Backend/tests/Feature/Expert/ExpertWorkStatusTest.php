<?php

namespace Tests\Feature\Expert;

use App\Models\SysExpert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/experts/{id}/work-status — 切换工作状态。
 */
class ExpertWorkStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->putJson('/api/v1/experts/1/work-status')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_空闲切换为繁忙(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert(['work_status' => 'FREE']);

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/work-status')
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.workStatus', 'BUSY');

        $this->assertDatabaseHas('expert', ['id' => $expert->id, 'work_status' => 'BUSY']);
    }

    public function test_繁忙切换为空闲(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert(['work_status' => 'BUSY']);

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id.'/work-status')
            ->assertStatus(200)
            ->assertJsonPath('data.workStatus', 'FREE');

        $this->assertDatabaseHas('expert_operation_log', [
            'expert_id' => $expert->id,
            'action' => '切换工作状态',
            'detail' => '繁忙 → 空闲',
        ]);
    }

    public function test_专家不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/99999999/work-status')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    private function createExpert(array $overrides = []): SysExpert
    {
        return SysExpert::create(array_merge([
            'name' => '工作状态专家',
            'phone' => '139'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'title' => 'ATTENDING',
            'dept' => '急诊科',
            'status' => 1,
            'work_status' => 'FREE',
        ], $overrides));
    }
}
