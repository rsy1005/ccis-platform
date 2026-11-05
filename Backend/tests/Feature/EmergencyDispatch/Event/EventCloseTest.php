<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Enums\Ems\EventStatus;
use App\Models\EmsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * POST /api/v1/events/{id}/close — 关闭事件。
 */
class EventCloseTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL.'/1/close')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_事件不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/999999/close')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_关闭成功(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ACCEPTED->value,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/close');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '关闭成功')
            ->assertJsonPath('data.status', EventStatus::CLOSED->value)
            ->assertJsonPath('data.closedAt', fn ($v) => ! empty($v));

        $this->assertDatabaseHas('ems_event', [
            'id' => $event->id,
            'status' => EventStatus::CLOSED->value,
        ]);
    }

    public function test_重复关闭幂等(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::CLOSED->value,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$event->id.'/close');

        // CLOSE 动作对 CLOSED 状态幂等（allowedFrom 返回 true 且 targetStatus 相同）
        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', EventStatus::CLOSED->value);
    }
}
