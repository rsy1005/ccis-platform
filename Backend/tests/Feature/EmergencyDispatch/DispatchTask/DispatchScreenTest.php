<?php

namespace Tests\Feature\EmergencyDispatch\DispatchTask;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/dispatch/screen — 实时调度大屏。
 */
class DispatchScreenTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/dispatch/screen';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_调度大屏查询成功(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true);

        $this->assertArrayHasKey('data', $response->json());
    }
}
