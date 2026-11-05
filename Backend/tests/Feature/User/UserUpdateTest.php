<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/users/{userId} — 更新人员信息。
 */
class UserUpdateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/users';

    public function test_未登录返回401(): void
    {
        $this->putJson(self::URL.'/1', [])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_用户不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/999999', ['name' => '新名字'])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_修改姓名和职称成功(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create([
            'name' => '旧名字',
            'job_title' => '旧职称',
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$target->id, [
                'name' => '新名字',
                'jobTitle' => '新职称',
                'phone' => '13800009999',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '更新成功')
            ->assertJsonPath('data.name', '新名字')
            ->assertJsonPath('data.jobTitle', '新职称')
            ->assertJsonPath('data.phone', '13800009999');

        $this->assertDatabaseHas('sys_user', [
            'id' => $target->id,
            'name' => '新名字',
            'job_title' => '新职称',
            'phone' => '13800009999',
        ]);
    }

    public function test_非法性别枚举返回422(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$target->id, ['gender' => 'INVALID'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_邮箱格式错误返回422(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$target->id, ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
