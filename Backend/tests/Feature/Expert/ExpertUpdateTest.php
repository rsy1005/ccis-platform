<?php

namespace Tests\Feature\Expert;

use App\Models\SysExpert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/experts/{id} — 编辑专家。
 */
class ExpertUpdateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_未登录返回401(): void
    {
        $this->putJson('/api/v1/experts/1', [])->assertStatus(401)->assertJsonPath('code', 20001);
    }

    public function test_更新专家档案成功(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $response = $this->actingAs($viewer, 'api')->putJson('/api/v1/experts/'.$expert->id, [
            'name' => '李大勇',
            'phone' => '13900003333',
            'title' => 'DEPUTY_CHIEF',
            'dept' => '重症医学科',
            'hospital' => '市第二人民医院',
            'specialty' => '脓毒症救治',
            'email' => 'lidy@example.com',
            'remark' => '更新后的备注',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '更新成功')
            ->assertJsonPath('data.name', '李大勇')
            ->assertJsonPath('data.title', 'DEPUTY_CHIEF');

        $this->assertDatabaseHas('expert', [
            'id' => $expert->id,
            'name' => '李大勇',
            'phone' => '13900003333',
            'dept' => '重症医学科',
        ]);

        $this->assertDatabaseHas('expert_operation_log', [
            'expert_id' => $expert->id,
            'action' => '编辑信息',
        ]);
    }

    public function test_专家不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/99999999', [
                'name' => '不存在',
                'phone' => '13900004444',
                'title' => 'CHIEF',
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_手机号与其他专家重复返回409(): void
    {
        $viewer = User::factory()->create();
        $this->createExpert(['phone' => '13900005555']);
        $expert = $this->createExpert(['phone' => '13900006666']);

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id, [
                'name' => $expert->name,
                'phone' => '13900005555',
                'title' => 'CHIEF',
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30003);
    }

    public function test_职称缺失返回422(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert();

        $this->actingAs($viewer, 'api')
            ->putJson('/api/v1/experts/'.$expert->id, [
                'name' => '李大勇',
                'phone' => '13900007777',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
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
}
