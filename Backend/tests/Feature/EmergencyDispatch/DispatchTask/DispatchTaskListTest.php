<?php

namespace Tests\Feature\EmergencyDispatch\DispatchTask;

use App\Models\EmsDispatchTask;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * GET /api/v1/dispatch/tasks — 120 待派车列表。
 */
class DispatchTaskListTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/dispatch/tasks';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_默认只返回EXT_120来源的待派车任务(): void
    {
        $viewer = User::factory()->create();

        DB::table('ems_dispatch_task')->insert([
            'task_no' => 'TASK001',
            'source' => 'EXT_120',
            'status' => 'PENDING',
            'call_time' => now(),
            'address' => '医院A地址',
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);

        DB::table('ems_dispatch_task')->insert([
            'task_no' => 'TASK002',
            'source' => 'MANUAL',
            'status' => 'PENDING',
            'call_time' => now(),
            'address' => '医院B地址',
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);

        DB::table('ems_dispatch_task')->insert([
            'task_no' => 'TASK003',
            'source' => 'EXT_120',
            'status' => 'DISPATCHED',
            'call_time' => now(),
            'address' => '医院C地址',
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 1);
    }

    public function test_按source筛选(): void
    {
        $viewer = User::factory()->create();

        DB::table('ems_dispatch_task')->insert([
            'task_no' => 'TASK004',
            'source' => 'MANUAL',
            'status' => 'PENDING',
            'call_time' => now(),
            'address' => '手动任务',
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?source=MANUAL&status=PENDING');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 1);
    }

    public function test_分页参数生效(): void
    {
        $viewer = User::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            DB::table('ems_dispatch_task')->insert([
                'task_no' => 'TASK'.$i,
                'source' => 'EXT_120',
                'status' => 'PENDING',
                'call_time' => now(),
                'address' => '地址'.$i,
                'sync_status' => 'NONE',
                'created_by' => $viewer->id,
                'updated_by' => $viewer->id,
            ]);
        }

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageNum=1&pageSize=3');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 5);

        $this->assertCount(3, $response->json('data.list'));
    }

    public function test_page_size超过上限返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_非法source枚举返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?source=UNKNOWN')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_返回数据结构完整(): void
    {
        $viewer = User::factory()->create();

        DB::table('ems_dispatch_task')->insert([
            'task_no' => 'TASK005',
            'source' => 'EXT_120',
            'status' => 'PENDING',
            'call_time' => now(),
            'address' => '测试地址',
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200);
        $this->assertNotEmpty($response->json('data.list'));

        $first = $response->json('data.list')[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('taskNo', $first);
        $this->assertArrayHasKey('status', $first);
        $this->assertArrayHasKey('callTime', $first);
        $this->assertArrayHasKey('address', $first);
        $this->assertArrayHasKey('patientSummary', $first);
        $this->assertArrayHasKey('source', $first);
    }
}
