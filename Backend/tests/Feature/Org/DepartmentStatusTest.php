<?php

namespace Tests\Feature\Org;

use App\Models\OrgDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/departments/{id}/status — 启用/停用科室。
 */
class DepartmentStatusTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/departments';

    public function test_未登录返回401(): void
    {
        $this->putJson(self::URL.'/1/status', ['status' => 'ENABLED'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_status必填(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id.'/status', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_科室不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/999999/status', ['status' => 'ENABLED'])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_停用科室成功(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create(['status' => 'ENABLED']);

        $response = $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id.'/status', ['status' => 'DISABLED']);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '状态切换成功')
            ->assertJsonPath('data.status', 'DISABLED');

        $this->assertDatabaseHas('org_department', [
            'id' => $dept->id,
            'status' => 'DISABLED',
        ]);
    }

    public function test_启用科室成功(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create(['status' => 'DISABLED']);

        $response = $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id.'/status', ['status' => 'ENABLED']);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'ENABLED');
    }

    public function test_非法状态枚举返回422(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id.'/status', ['status' => 'UNKNOWN'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
