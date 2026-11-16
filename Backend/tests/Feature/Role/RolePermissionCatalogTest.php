<?php

namespace Tests\Feature\Role;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/roles/permissions — 全部可分配权限点。
 */
class RolePermissionCatalogTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/roles/permissions';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_返回全部权限点(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAsWithPermission($viewer, 'system:role')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['code', 'name', 'module', 'actions'],
                ],
            ]);

        $this->assertCount(23, $response->json('data'));
    }

    public function test_权限点包含角色权限与模块枚举合法(): void
    {
        $viewer = User::factory()->create();

        $data = $this->actingAsWithPermission($viewer, 'system:role')->getJson(self::URL)->json('data');

        $codes = array_column($data, 'code');
        $this->assertContains('system:role', $codes);
        $this->assertContains('dispatch:event', $codes);

        $modules = ['dispatch', 'warning', 'quality', 'patient', 'bed', 'system'];
        foreach ($data as $item) {
            $this->assertContains($item['module'], $modules);
            $this->assertNotEmpty($item['actions']);
        }
    }

    public function test_权限编码格式为模块资源(): void
    {
        $viewer = User::factory()->create();

        $data = $this->actingAsWithPermission($viewer, 'system:role')->getJson(self::URL)->json('data');

        foreach ($data as $item) {
            $this->assertMatchesRegularExpression('/^[a-z]+:[a-z]+$/', $item['code']);
        }
    }
}
