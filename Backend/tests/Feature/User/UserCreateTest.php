<?php

namespace Tests\Feature\User;

use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * POST /api/v1/users — 创建医务人员账号。
 */
class UserCreateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/users';

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL, ['loginName' => 'test'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_登录名必填(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, ['name' => '测试医生'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_姓名必填(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, ['loginName' => 'test_doc'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_初始密码必填且最少8位(): void
    {
        $viewer = User::factory()->create();

        // 缺少 initialPassword
        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'loginName' => 'newdoc',
                'name' => '新医生',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        // 密码太短
        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'loginName' => 'newdoc2',
                'name' => '新医生2',
                'initialPassword' => '123',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_自动取登录人机构创建成功(): void
    {
        $org = OrgOrganization::factory()->create();
        $viewer = User::factory()->create(['org_id' => $org->id]);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'loginName' => 'auto_doc',
            'name' => '自动机构医生',
            'initialPassword' => 'Passw0rd@2026',
            'phone' => '13900002222',
            'gender' => 'MALE',
            'jobTitle' => '主治医师',
            'occupation' => 'DOCTOR',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '创建成功')
            ->assertJsonPath('data.loginName', 'auto_doc')
            ->assertJsonPath('data.name', '自动机构医生')
            ->assertJsonPath('data.status', 'ENABLED')
            ->assertJsonPath('data.orgId', (string) $org->id);

        $this->assertDatabaseHas('sys_user', [
            'login_name' => 'auto_doc',
            'name' => '自动机构医生',
            'org_id' => $org->id,
            'status' => 'ENABLED',
            'employment_status' => 'ACTIVE',
        ]);
    }

    public function test_显式指定机构创建成功(): void
    {
        $org = OrgOrganization::factory()->create();
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'loginName' => 'explicit_doc',
            'name' => '指定机构医生',
            'initialPassword' => 'Passw0rd@2026',
            'orgId' => (string) $org->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.orgId', (string) $org->id);
    }

    public function test_登录名自动小写归一(): void
    {
        // 未显式指定机构时按登录人机构兜底，故登录人必须有机构
        $org = OrgOrganization::factory()->create();
        $viewer = User::factory()->create(['org_id' => $org->id]);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'loginName' => 'UpperCase_Doc',
            'name' => '大小写医生',
            'initialPassword' => 'Passw0rd@2026',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.loginName', 'uppercase_doc');
    }

    public function test_登录名重复返回409(): void
    {
        $existing = User::factory()->create(['login_name' => 'dup_doc']);
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'loginName' => 'dup_doc',
                'name' => '重复医生',
                'initialPassword' => 'Passw0rd@2026',
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30003);
    }

    public function test_非法性别枚举返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'loginName' => 'gender_err',
                'name' => '性别错误',
                'initialPassword' => 'Passw0rd@2026',
                'gender' => 'UNKNOWN_GENDER',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_无机构时创建返回422(): void
    {
        $viewer = User::factory()->create(['org_id' => null]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'loginName' => 'no_org_doc',
                'name' => '无机构医生',
                'initialPassword' => 'Passw0rd@2026',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10005);
    }

    public function test_不返回密码哈希(): void
    {
        $org = OrgOrganization::factory()->create();
        $viewer = User::factory()->create(['org_id' => $org->id]);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'loginName' => 'no_hash_doc',
            'name' => '哈希隐藏医生',
            'initialPassword' => 'Passw0rd@2026',
        ]);

        $response->assertStatus(200);
        $this->assertArrayNotHasKey('passwordHash', $response->json('data'));
    }
}
