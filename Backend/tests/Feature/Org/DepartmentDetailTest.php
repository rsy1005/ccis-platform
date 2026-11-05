<?php

namespace Tests\Feature\Org;

use App\Models\OrgDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/departments/{id} — 科室详情。
 */
class DepartmentDetailTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/departments';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL.'/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_科室不存在返回404(): void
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
        $dept = OrgDepartment::factory()->create([
            'name' => '测试重症科',
            'type' => 'CLINICAL',
            'status' => 'ENABLED',
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$dept->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string) $dept->id)
            ->assertJsonPath('data.name', '测试重症科')
            ->assertJsonPath('data.type', 'CLINICAL')
            ->assertJsonPath('data.status', 'ENABLED');
    }

    public function test_返回数据结构完整(): void
    {
        $viewer = User::factory()->create();
        $dept = OrgDepartment::factory()->create();

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$dept->id);

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('name', $data);
        $this->assertArrayHasKey('type', $data);
        $this->assertArrayHasKey('status', $data);
        $this->assertArrayHasKey('orgId', $data);
        $this->assertArrayHasKey('orgName', $data);
        $this->assertArrayHasKey('code', $data);
        $this->assertArrayHasKey('isPublic', $data);
        $this->assertArrayHasKey('isWorkUnit', $data);
    }
}
