<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Enums\Ems\EventAction;
use App\Enums\Ems\EventStatus;
use App\Models\EmsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * POST /api/v1/events/{id}/status — 事件状态推进。
 */
class EventStatusTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL.'/1/status', ['action' => 'DISPATCH'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_action必填(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create(['status' => EventStatus::ACCEPTED->value]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_action非法枚举返回422(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create(['status' => EventStatus::ACCEPTED->value]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', ['action' => 'INVALID_ACTION'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_事件不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/999999/status', ['action' => 'DISPATCH'])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_ACCEPTED状态执行DISPATCH成功推进到DISPATCHED(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ACCEPTED->value,
            'version' => 0,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', [
                'action' => 'DISPATCH',
                'version' => 0,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', EventStatus::DISPATCHED->value)
            ->assertJsonPath('data.action', 'DISPATCH')
            ->assertJsonPath('data.version', 1);

        $this->assertDatabaseHas('ems_event', [
            'id' => $event->id,
            'status' => EventStatus::DISPATCHED->value,
            'version' => 1,
        ]);
    }

    public function test_DISPATCHED状态执行ARRIVE_SCENE成功(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::DISPATCHED->value,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', ['action' => 'ARRIVE_SCENE']);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', EventStatus::ON_SCENE->value);
    }

    public function test_ON_SCENE执行START_TRANSPORT成功(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ON_SCENE->value,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', ['action' => 'START_TRANSPORT']);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', EventStatus::TRANSPORTING->value);
    }

    public function test_非法流转返回409(): void
    {
        $viewer = User::factory()->create();
        // CLOSED 状态不允许再 DISPATCH
        $event = EmsEvent::factory()->create(['status' => EventStatus::CLOSED->value]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', ['action' => 'DISPATCH'])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_乐观锁版本冲突返回409(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ACCEPTED->value,
            'version' => 5,
        ]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', [
                'action' => 'DISPATCH',
                'version' => 0,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_重复动作幂等返回成功(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ACCEPTED->value,
        ]);

        // ACCEPT 动作，当前已经是 ACCEPTED，重复执行应幂等
        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', ['action' => 'ACCEPT']);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', EventStatus::ACCEPTED->value);
    }

    public function test_CLOSE可从任意非CLOSED状态执行(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ACCEPTED->value,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/status', ['action' => 'CLOSE']);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', EventStatus::CLOSED->value);
    }
}
