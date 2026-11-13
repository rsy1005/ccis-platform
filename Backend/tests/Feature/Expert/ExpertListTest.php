<?php

namespace Tests\Feature\Expert;

use App\Models\SysExpert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/experts — 专家列表。
 */
class ExpertListTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/experts';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_默认分页每页十条(): void
    {
        $viewer = User::factory()->create();
        $this->seedExperts(12, ['dept' => '分页专用科室']);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?dept=分页专用科室');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 10)
            ->assertJsonPath('data.total', 12);

        $this->assertCount(10, $response->json('data.list'));
    }

    public function test_关键字模糊匹配姓名(): void
    {
        $viewer = User::factory()->create();
        $expert = $this->createExpert(['name' => '钱多多']);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?keyword=钱多多');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.id', (string) $expert->id);
    }

    public function test_按科室筛选(): void
    {
        $viewer = User::factory()->create();
        $this->createExpert(['dept' => '心内科专家库']);
        $this->createExpert(['dept' => '呼吸内科专家库']);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?dept=心内科');

        $response->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->assertSame('心内科专家库', $response->json('data.list.0.dept'));
    }

    public function test_按职称筛选(): void
    {
        $viewer = User::factory()->create();
        $this->createExpert(['title' => 'RESIDENT', 'dept' => '职称筛选专用']);
        $this->createExpert(['title' => 'CHIEF', 'dept' => '职称筛选专用']);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?dept=职称筛选专用&title=CHIEF');

        $response->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->assertSame('CHIEF', $response->json('data.list.0.title'));
    }

    public function test_按停用状态筛选(): void
    {
        $viewer = User::factory()->create();
        $this->createExpert(['status' => 1, 'dept' => '状态筛选专用']);
        $disabled = $this->createExpert(['status' => 0, 'dept' => '状态筛选专用']);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?dept=状态筛选专用&status=0');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.id', (string) $disabled->id);
    }

    public function test_页大小超过上限返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_非法职称返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?title=UNKNOWN')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    private function seedExperts(int $count, array $overrides = []): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->createExpert($overrides);
        }
    }

    private function createExpert(array $overrides = []): SysExpert
    {
        return SysExpert::create(array_merge([
            'name' => '测试专家',
            'phone' => $this->phone(),
            'title' => 'CHIEF',
            'dept' => '急诊科',
            'status' => 1,
            'work_status' => 'FREE',
        ], $overrides));
    }

    private function phone(): string
    {
        return '139'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    }
}
