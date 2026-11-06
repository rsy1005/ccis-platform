<?php

namespace Tests\Feature\Org;

use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * POST /api/v1/orgs/{orgId}/departments — 新增科室。
 */
class DepartmentCreateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/orgs';

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL.'/1/departments', ['name' => '测试科'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_科室名称必填(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$org->id.'/departments', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_科室类型必填(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$org->id.'/departments', [
                'name' => '新科室',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_isPublic必填(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$org->id.'/departments', [
                'name' => '新科室',
                'type' => 'CLINICAL',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_isWorkUnit必填(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$org->id.'/departments', [
                'name' => '新科室',
                'type' => 'CLINICAL',
                'isPublic' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_新增科室成功(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL.'/'.$org->id.'/departments', [
            'name' => '急诊医学科',
            'type' => 'CLINICAL',
            'isPublic' => true,
            'isWorkUnit' => true,
            'code' => 'DEPT-EM-001',
            'description' => '急诊医学科简介',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '创建成功')
            ->assertJsonPath('data.name', '急诊医学科')
            ->assertJsonPath('data.type', 'CLINICAL')
            ->assertJsonPath('data.status', 'ENABLED')
            ->assertJsonPath('data.orgId', (string) $org->id)
            ->assertJsonPath('data.isPublic', true)
            ->assertJsonPath('data.isWorkUnit', true);

        $this->assertDatabaseHas('org_department', [
            'name' => '急诊医学科',
            'type' => 'CLINICAL',
            'org_id' => $org->id,
            'status' => 'ENABLED',
        ]);
    }

    public function test_非法科室类型返回422(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$org->id.'/departments', [
                'name' => '新科室',
                'type' => 'UNKNOWN_TYPE',
                'isPublic' => true,
                'isWorkUnit' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_机构不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/999999/departments', [
                'name' => '新科室',
                'type' => 'CLINICAL',
                'isPublic' => true,
                'isWorkUnit' => true,
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_科室名称超长返回422(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$org->id.'/departments', [
                'name' => str_repeat('超', 65),
                'type' => 'CLINICAL',
                'isPublic' => true,
                'isWorkUnit' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
