<?php

namespace Tests\Feature\EmergencyDispatch\DispatchTask;

use App\Enums\Ems\EventStatus;
use App\Models\EmsAmbulance;
use App\Models\EmsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * POST /api/v1/dispatch/tasks — 手工创建调度任务。
 */
class DispatchTaskCreateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/dispatch/tasks';

    /**
     * @return array{id: int, vehicleCode: string, plateNo: string}
     */
    private function makeAmbulance(User $viewer): array
    {
        $vehicleCode = 'AMB-TEST-'.uniqid();
        $plateNo = '川A'.mt_rand(10000, 99999);

        $id = (int) DB::table('ems_ambulance')->insertGetId([
            'vehicle_code' => $vehicleCode,
            'plate_no' => $plateNo,
            // 派车要求车辆在线且处于待命（STANDBY）状态
            'status' => 'STANDBY',
            'online' => true,
            'sync_status' => 'NONE',
            'created_by' => $viewer->id,
            'updated_by' => $viewer->id,
        ]);

        return ['id' => $id, 'vehicleCode' => $vehicleCode, 'plateNo' => $plateNo];
    }

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL, ['ambulanceId' => 1])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_ambulanceId必填(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_自动建事件方式创建调度任务成功(): void
    {
        $viewer = User::factory()->create();
        $ambulance = $this->makeAmbulance($viewer);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'source' => 'MANUAL',
            'ambulanceId' => $ambulance['id'],
            'extTaskNo' => 'MANUAL-001-auto-create',
            'chiefComplaint' => '胸痛3小时',
            'address' => '某医院门口',
            'occurredAt' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
            'riskLevel' => 'HIGH',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '创建成功')
            // 出警成功后事件与任务状态同步推进为 DISPATCHED
            ->assertJsonPath('data.taskStatus', EventStatus::DISPATCHED->value)
            ->assertJsonPath('data.eventStatus', EventStatus::DISPATCHED->value)
            ->assertJsonPath('data.eventCreated', true)
            ->assertJsonPath('data.vehicleCode', $ambulance['vehicleCode'])
            ->assertJsonPath('data.plateNo', $ambulance['plateNo']);

        $this->assertDatabaseHas('ems_event', [
            'id' => $response->json('data.eventId'),
            'status' => EventStatus::DISPATCHED->value,
            'source' => 'MANUAL',
            'risk_level' => 'HIGH',
        ]);

        $this->assertDatabaseHas('ems_dispatch_task', [
            'id' => $response->json('data.taskId'),
            'ambulance_id' => $ambulance['id'],
        ]);
    }

    public function test_关联已有事件创建调度任务成功(): void
    {
        $viewer = User::factory()->create();
        $ambulance = $this->makeAmbulance($viewer);
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ACCEPTED->value,
        ]);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'ambulanceId' => $ambulance['id'],
            'eventId' => (string) $event->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.eventId', (string) $event->id)
            ->assertJsonPath('data.eventCreated', false)
            ->assertJsonPath('data.eventStatus', EventStatus::DISPATCHED->value);
    }

    public function test_事件不存在返回422(): void
    {
        $viewer = User::factory()->create();
        $ambulance = $this->makeAmbulance($viewer);

        // eventId 由 FormRequest 的 exists 规则拦截，参数校验失败返回 422
        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'ambulanceId' => $ambulance['id'],
                'eventId' => '999999',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_救护车不存在返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'ambulanceId' => '999999',
                'extTaskNo' => 'MANUAL-002-ambulance-not-found',
                'chiefComplaint' => '胸痛',
                'address' => '地址',
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_自动建事件时extTaskNo必填(): void
    {
        $viewer = User::factory()->create();
        $ambulance = $this->makeAmbulance($viewer);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'ambulanceId' => $ambulance['id'],
                'chiefComplaint' => '胸痛',
                'address' => '地址',
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_关闭状态的事件不允许派车(): void
    {
        $viewer = User::factory()->create();
        $ambulance = $this->makeAmbulance($viewer);
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::CLOSED->value,
        ]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'ambulanceId' => $ambulance['id'],
                'eventId' => (string) $event->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_事发时间晚于当前返回422(): void
    {
        $viewer = User::factory()->create();
        $ambulance = $this->makeAmbulance($viewer);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'ambulanceId' => $ambulance['id'],
                'extTaskNo' => 'MANUAL-003-future-time',
                'chiefComplaint' => '胸痛',
                'address' => '地址',
                'occurredAt' => now()->addDay()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10005);
    }
}
