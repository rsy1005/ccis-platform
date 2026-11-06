<?php

namespace Tests\Feature\EmergencyDispatch\DispatchTask;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/dispatch/vehicle-options — 派车车辆下拉。
 */
class DispatchVehicleOptionsTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/dispatch/vehicle-options';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_派车车辆下拉查询成功(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data']);
    }

    public function test_按机构筛选车辆(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId=1');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0);
    }
}
