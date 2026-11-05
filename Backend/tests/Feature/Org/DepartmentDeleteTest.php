<?php

namespace Tests\Feature\Org;

use App\Models\OrgDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * DELETE /api/v1/departments/{id} — 停用科室。
 */
class DepartmentDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/departments';

    public function test_未登录返回401(): void
    {
        $this->deleteJson(self::URL.'/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_科室不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->deleteJson(self::URL.'/999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_停用科室成功(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create(['status' => 'ENABLED']);

        $response = $this->actingAs($viewer, 'api')
            ->deleteJson(self::URL.'/'.$dept->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '停用成功');

        $this->assertDatabaseHas('org_department', [
            'id' => $dept->id,
            'status' => 'DISABLED',
        ]);
    }
}
