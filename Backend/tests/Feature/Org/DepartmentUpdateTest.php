<?php

namespace Tests\Feature\Org;

use App\Models\OrgDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/departments/{id} — 修改科室。
 */
class DepartmentUpdateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/departments';

    public function test_未登录返回401(): void
    {
        $this->putJson(self::URL.'/1', ['version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_version必填(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id, ['name' => '新名称'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_科室不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/999999', ['version' => 0])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_修改科室名称和描述成功(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create([
            'name' => '旧科室名',
            'description' => '旧描述',
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id, [
                'version' => 0,
                'name' => '新科室名',
                'description' => '新描述',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '更新成功')
            ->assertJsonPath('data.name', '新科室名')
            ->assertJsonPath('data.description', '新描述');

        $this->assertDatabaseHas('org_department', [
            'id' => $dept->id,
            'name' => '新科室名',
            'description' => '新描述',
        ]);
    }

    public function test_修改科室类型成功(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create(['type' => 'CLINICAL']);

        $response = $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id, [
                'version' => 0,
                'type' => 'ADMIN',
                'isPublic' => false,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.type', 'ADMIN')
            ->assertJsonPath('data.isPublic', false);
    }

    public function test_非法科室类型返回422(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id, [
                'version' => 0,
                'type' => 'INVALID_TYPE',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_名称为空返回422(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$dept->id, [
                'version' => 0,
                'name' => '',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
