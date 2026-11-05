<?php

namespace Tests\Feature\Org;

use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/departments — 科室列表。
 */
class DepartmentListTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/departments';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL.'?orgId=1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_orgId必填(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_按机构查询科室成功(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        OrgDepartment::factory()->count(3)->create(['org_id' => $org->id]);
        OrgDepartment::factory()->count(2)->create(); // 其他机构

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 20)
            ->assertJsonPath('data.total', 3);
    }

    public function test_按科室类型筛选(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        OrgDepartment::factory()->count(2)->create([
            'org_id' => $org->id,
            'type' => 'CLINICAL',
        ]);
        OrgDepartment::factory()->count(3)->create([
            'org_id' => $org->id,
            'type' => 'ADMIN',
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id.'&type=CLINICAL');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 2);
    }

    public function test_按状态筛选(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        OrgDepartment::factory()->count(2)->create([
            'org_id' => $org->id,
            'status' => 'ENABLED',
        ]);
        OrgDepartment::factory()->count(3)->create([
            'org_id' => $org->id,
            'status' => 'DISABLED',
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id.'&status=ENABLED');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 2);
    }

    public function test_分页参数生效(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        OrgDepartment::factory()->count(5)->create(['org_id' => $org->id]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id.'&pageNum=1&pageSize=3');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 5);

        $this->assertCount(3, $response->json('data.list'));
    }

    public function test_非法科室类型返回422(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id.'&type=UNKNOWN')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_返回数据结构完整(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();
        OrgDepartment::factory()->create(['org_id' => $org->id]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id);

        $response->assertStatus(200);
        $this->assertNotEmpty($response->json('data.list'));

        $first = $response->json('data.list')[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayHasKey('type', $first);
        $this->assertArrayHasKey('status', $first);
        $this->assertArrayHasKey('orgId', $first);
        $this->assertArrayHasKey('orgName', $first);
    }
}
