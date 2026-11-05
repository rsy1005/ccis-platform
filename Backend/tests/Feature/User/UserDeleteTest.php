<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * DELETE /api/v1/users/{id} — 删除人员（软删除）。
 */
class UserDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/users';

    public function test_未登录返回401(): void
    {
        $this->deleteJson(self::URL.'/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_用户不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->deleteJson(self::URL.'/999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_删除成功软删除(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')
            ->deleteJson(self::URL.'/'.$target->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '删除成功');

        // 软删除：查询不返回
        $this->assertNull(User::query()->find($target->id));
        $this->assertNotNull(User::withTrashed()->find($target->id));
    }
}
