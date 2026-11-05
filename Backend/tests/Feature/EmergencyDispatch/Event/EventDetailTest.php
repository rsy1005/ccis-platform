<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Models\EmsEvent;
use App\Models\PatPatient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/events/{id} — 急救事件详情。
 */
class EventDetailTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL.'/1')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_事件不存在返回404(): void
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
        $patient = PatPatient::factory()->create();
        $event = EmsEvent::factory()->create([
            'patient_id' => $patient->id,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$event->id);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string) $event->id)
            ->assertJsonPath('data.eventNo', $event->event_no)
            ->assertJsonPath('data.status', $event->status)
            ->assertJsonPath('data.patient.id', (string) $patient->id);
    }

    public function test_无患者时patient字段为null(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create(['patient_id' => null]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$event->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.patient', null);
    }

    public function test_返回数据结构完整(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create();

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'/'.$event->id);

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('eventNo', $data);
        $this->assertArrayHasKey('status', $data);
        $this->assertArrayHasKey('riskLevel', $data);
        $this->assertArrayHasKey('chiefComplaint', $data);
        $this->assertArrayHasKey('callTime', $data);
        $this->assertArrayHasKey('occurredAt', $data);
        $this->assertArrayHasKey('targetOrgId', $data);
        $this->assertArrayHasKey('patient', $data);
        $this->assertArrayHasKey('version', $data);
        $this->assertArrayHasKey('latestDispatchTask', $data);
        $this->assertArrayHasKey('ambulance', $data);
    }
}
