<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Enums\Ems\EventSource;
use App\Enums\Ems\EventStatus;
use App\Enums\Ems\RiskLevel;
use App\Models\EmsEvent;
use App\Models\PatPatient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * POST /api/v1/events — 接警建档。
 */
class EventCreateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL, ['source' => 'MANUAL'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_默认接警建档成功(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, []);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '建档成功')
            ->assertJsonPath('data.status', EventStatus::ACCEPTED->value)
            ->assertJsonPath('data.source', EventSource::MANUAL->value)
            ->assertJsonPath('data.riskLevel', RiskLevel::MEDIUM->value)
            ->assertJsonPath('data.version', 0);

        $this->assertMatchesRegularExpression('/^EVT\d+$/', $response->json('data.eventNo'));

        $this->assertDatabaseHas('ems_event', [
            'id' => $response->json('data.id'),
            'status' => EventStatus::ACCEPTED->value,
            'source' => EventSource::MANUAL->value,
            'risk_level' => RiskLevel::MEDIUM->value,
            'version' => 0,
            'patient_id' => null,
        ]);
    }

    public function test_带患者接警建档成功(): void
    {
        $viewer = User::factory()->create();
        $patient = PatPatient::factory()->create();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'source' => 'EXT_120',
            'patientId' => (string) $patient->id,
            'patientType' => 'FORMAL',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.source', 'EXT_120')
            ->assertJsonPath('data.patientId', (string) $patient->id)
            ->assertJsonPath('data.patientType', 'FORMAL');

        $this->assertDatabaseHas('ems_event', [
            'id' => $response->json('data.id'),
            'source' => 'EXT_120',
            'patient_id' => $patient->id,
        ]);
    }

    public function test_事件来源非法枚举返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, ['source' => 'PLANE'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_绑定患者不存在返回422(): void
    {
        $viewer = User::factory()->create();

        // patientId 由 FormRequest 的 exists 规则拦截，参数校验失败返回 422
        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'source' => 'MANUAL',
                'patientId' => '999999999',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_患者类型非法枚举返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'source' => 'MANUAL',
                'patientType' => 'UNKNOWN_TYPE',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_建档后事件号唯一(): void
    {
        $viewer = User::factory()->create();
        $baseline = EmsEvent::query()->count();

        $first = $this->actingAs($viewer, 'api')->postJson(self::URL, []);
        $second = $this->actingAs($viewer, 'api')->postJson(self::URL, []);

        $this->assertNotSame(
            $first->json('data.eventNo'),
            $second->json('data.eventNo')
        );

        $this->assertSame($baseline + 2, EmsEvent::query()->count());
    }

    public function test_建档自动记录创建人和时间(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, []);

        $this->assertDatabaseHas('ems_event', [
            'id' => $response->json('data.id'),
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);
    }
}
