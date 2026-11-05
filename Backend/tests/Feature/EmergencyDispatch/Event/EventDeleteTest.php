<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\Ems\EventStatus;
use App\Models\EmsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * DELETE /api/v1/events/{id} — 事件作废（软删除）。
 */
class EventDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    private function makeTask(User $viewer, int $eventId, string $status): void
    {
        DB::table('ems_dispatch_task')->insert([
            'task_no' => 'TASK-DEL-'.uniqid(),
            'source' => 'MANUAL',
            'event_id' => $eventId,
            'status' => $status,
            'call_time' => now(),
            'address' => '测试地址',
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);
    }

    public function test_未登录返回401(): void
    {
        $this->deleteJson(self::URL.'/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_事件不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->deleteJson(self::URL.'/999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_作废成功(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create();

        $response = $this->actingAs($viewer, 'api')
            ->deleteJson(self::URL.'/'.$event->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '作废成功')
            ->assertJsonPath('data.id', (string) $event->id)
            ->assertJsonPath('data.deleted', true);

        // 软删除：查询不返回，withTrashed 可查到
        $this->assertNull(EmsEvent::query()->find($event->id));
        $this->assertNotNull(EmsEvent::withTrashed()->find($event->id));
        $this->assertNotNull($event->fresh());
    }

    public function test_存在进行中调度任务时不允许作废(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create();
        $this->makeTask($viewer, (int) $event->id, DispatchTaskStatus::PENDING->value);

        $this->actingAs($viewer, 'api')
            ->deleteJson(self::URL.'/'.$event->id)
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);

        // 事件不被删除
        $this->assertNotNull(EmsEvent::query()->find($event->id));
    }

    public function test_已完成调度任务不阻止作废(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create();
        $this->makeTask($viewer, (int) $event->id, DispatchTaskStatus::COMPLETED->value);

        $response = $this->actingAs($viewer, 'api')
            ->deleteJson(self::URL.'/'.$event->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.deleted', true);
    }
}
