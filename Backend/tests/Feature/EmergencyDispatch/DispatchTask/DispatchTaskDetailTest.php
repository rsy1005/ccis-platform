<?php

namespace Tests\Feature\EmergencyDispatch\DispatchTask;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * GET /api/v1/dispatch/tasks/{id} — 任务详情。
 */
class DispatchTaskDetailTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/dispatch/tasks';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL.'/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_任务不存在返回404(): void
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

        $taskId = (int) DB::table('ems_dispatch_task')->insertGetId([
            'task_no' => 'TASK-DETAIL-001',
            'source' => 'MANUAL',
            'status' => 'PENDING',
            'call_time' => now(),
            'address' => '测试地址详情',
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$taskId);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string) $taskId)
            ->assertJsonPath('data.taskNo', 'TASK-DETAIL-001')
            ->assertJsonPath('data.address', '测试地址详情');
    }

    public function test_返回数据结构完整(): void
    {
        $viewer = User::factory()->create();

        $taskId = (int) DB::table('ems_dispatch_task')->insertGetId([
            'task_no' => 'TASK-DETAIL-002',
            'source' => 'MANUAL',
            'status' => 'PENDING',
            'call_time' => now(),
            'address' => '结构测试',
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$taskId);

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('taskNo', $data);
        $this->assertArrayHasKey('status', $data);
        $this->assertArrayHasKey('callTime', $data);
        $this->assertArrayHasKey('address', $data);
        $this->assertArrayHasKey('ambulanceId', $data);
        $this->assertArrayHasKey('vehicleCode', $data);
        $this->assertArrayHasKey('eventId', $data);
        $this->assertArrayHasKey('nodes', $data);
        $this->assertArrayHasKey('crew', $data);
    }
}
