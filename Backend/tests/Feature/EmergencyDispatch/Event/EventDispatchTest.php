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
 * POST /api/v1/events/{id}/dispatch — 一键出警。
 */
class EventDispatchTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    private function makeStandbyAmbulance(User $viewer): int
    {
        return (int) DB::table('ems_ambulance')->insertGetId([
            'vehicle_code' => 'AMB-DISP-'.uniqid(),
            'plate_no' => '川A'.mt_rand(10000, 99999),
            'status' => 'STANDBY',
            'online' => true,
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);
    }

    private function makeTask(User $viewer, int $eventId, string $status): int
    {
        return (int) DB::table('ems_dispatch_task')->insertGetId([
            'task_no' => 'TASK-DISP-'.uniqid(),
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
        $this->postJson(self::URL.'/1/dispatch')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_事件不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/999999/dispatch')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_ACCEPTED状态一键出警成功(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ACCEPTED->value,
        ]);
        $this->makeStandbyAmbulance($viewer);

        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/dispatch');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '出警处理成功')
            ->assertJsonPath('data.eventId', (string) $event->id)
            ->assertJsonPath('data.eventStatus', EventStatus::DISPATCHED->value)
            ->assertJsonPath('data.taskStatus', DispatchTaskStatus::DISPATCHED->value);

        $this->assertDatabaseHas('ems_event', [
            'id' => $event->id,
            'status' => EventStatus::DISPATCHED->value,
        ]);
    }

    public function test_非ACCEPTED状态不允许出警(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ON_SCENE->value,
        ]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/dispatch')
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_DISPATCHED状态重复出警幂等(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::DISPATCHED->value,
        ]);
        $this->makeTask($viewer, (int) $event->id, DispatchTaskStatus::PENDING->value);

        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/dispatch');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.eventStatus', EventStatus::DISPATCHED->value);
    }
}
