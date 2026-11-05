<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Models\EmsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/events/{id}/treatment-plan — 救治方案查询。
 */
class EventTreatmentPlanTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL.'/1/treatment-plan')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_事件不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/999999/treatment-plan')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_救治方案查询成功无匹配时plan为null(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create(['chief_complaint' => '随机症状']);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$event->id.'/treatment-plan');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.eventId', (string) $event->id)
            ->assertJsonPath('data.plan', null);
    }

    public function test_返回数据结构完整(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create();

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$event->id.'/treatment-plan');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertArrayHasKey('eventId', $data);
        $this->assertArrayHasKey('plan', $data);
        $this->assertArrayHasKey('latestNews', $data);
    }
}
