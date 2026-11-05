<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/users/{userId} — 人员详情。
 */
class UserDetailTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/users';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL.'/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_用户不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_详情查询成功(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create([
            'name' => '目标医生',
            'job_title' => '主任医师',
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$target->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string) $target->id)
            ->assertJsonPath('data.name', '目标医生')
            ->assertJsonPath('data.jobTitle', '主任医师')
            ->assertJsonPath('data.status', 'ENABLED');
    }

    public function test_不返回密码哈希(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$target->id);

        $response->assertStatus(200);
        $this->assertArrayNotHasKey('passwordHash', $response->json('data'));
    }
}
