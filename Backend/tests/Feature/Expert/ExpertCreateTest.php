<?php

namespace Tests\Feature\Expert;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * POST /api/v1/experts — 新增专家（同步开通账号）。
 */
class ExpertCreateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/experts';

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL, [])->assertStatus(401)->assertJsonPath('code', 20001);
    }

    public function test_创建专家并开通账号成功(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, $this->payload());

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '创建成功')
            ->assertJsonPath('data.name', '王建国')
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.workStatus', 'FREE')
            ->assertJsonPath('data.account.username', 'expwangjg')
            ->assertJsonPath('data.account.enabled', true);

        $this->assertDatabaseHas('expert', [
            'name' => '王建国',
            'phone' => '13900001111',
            'title' => 'CHIEF',
            'status' => 1,
        ]);

        $account = User::query()->where('login_name', 'expwangjg')->first();
        $this->assertNotNull($account);
        $this->assertNotSame('Passw0rd@2026', $account->password_hash);
        $this->assertTrue(Hash::check('Passw0rd@2026', $account->password_hash));

        $this->assertDatabaseHas('expert_operation_log', [
            'expert_name' => '王建国',
            'action' => '新增专家',
        ]);
    }

    public function test_手机号重复返回409(): void
    {
        $viewer = User::factory()->create();
        $this->actingAs($viewer, 'api')->postJson(self::URL, $this->payload())->assertStatus(200);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, $this->payload(['username' => 'expother']))
            ->assertStatus(409)
            ->assertJsonPath('code', 30003);
    }

    public function test_登录账号重复返回409(): void
    {
        $viewer = User::factory()->create();
        $this->actingAs($viewer, 'api')->postJson(self::URL, $this->payload())->assertStatus(200);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, $this->payload([
                'phone' => '13900002222',
                'username' => 'expwangjg',
            ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 30003);
    }

    public function test_手机号格式非法返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, $this->payload(['phone' => '12345']))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_登录账号格式非法返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, $this->payload(['username' => '1abc']))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_密码长度不足返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, $this->payload(['password' => '123']))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_职称非法返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, $this->payload(['title' => 'PROFESSOR']))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_邮箱格式非法返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, $this->payload(['email' => 'not-an-email']))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => '王建国',
            'phone' => '13900001111',
            'title' => 'CHIEF',
            'dept' => '急诊科',
            'hospital' => '市第一人民医院',
            'specialty' => '心肺复苏',
            'province' => '浙江省',
            'city' => '杭州市',
            'district' => '西湖区',
            'nationality' => '中国',
            'email' => 'wangjg@example.com',
            'remark' => '省级专家',
            'username' => 'expwangjg',
            'password' => 'Passw0rd@2026',
        ], $overrides);
    }
}
