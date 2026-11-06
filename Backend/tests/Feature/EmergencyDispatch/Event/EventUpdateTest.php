<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Enums\Ems\EventStatus;
use App\Models\EmsEvent;
use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/events/{id} — 事件信息修改。
 */
class EventUpdateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    public function test_未登录返回401(): void
    {
        $this->putJson(self::URL.'/1', ['version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_version必填(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create(['version' => 0]);

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$event->id, ['chiefComplaint' => '新主诉'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_事件不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/999999', ['version' => 0])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_修改主诉成功(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'chief_complaint' => '旧主诉',
            'status' => EventStatus::ACCEPTED->value,
            'version' => 0,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$event->id, [
                'version' => 0,
                'chiefComplaint' => '新主诉内容',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '修改成功')
            ->assertJsonPath('data.chiefComplaint', '新主诉内容')
            ->assertJsonPath('data.version', 1);

        $this->assertDatabaseHas('ems_event', [
            'id' => $event->id,
            'chief_complaint' => '新主诉内容',
            'version' => 1,
        ]);
    }

    public function test_修改风险等级和目标机构(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::ACCEPTED->value,
            'risk_level' => 'MEDIUM',
            'target_org_id' => null,
            'version' => 3,
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$event->id, [
                'version' => 3,
                'riskLevel' => 'HIGH',
                'targetOrgId' => (string) $org->id,
                'sceneNote' => '现场情况备注',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.riskLevel', 'HIGH')
            ->assertJsonPath('data.targetOrgId', (string) $org->id)
            ->assertJsonPath('data.sceneNote', '现场情况备注')
            ->assertJsonPath('data.version', 4);
    }

    public function test_关闭状态的事件不允许修改(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create([
            'status' => EventStatus::CLOSED->value,
            'version' => 0,
        ]);

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$event->id, [
                'version' => 0,
                'chiefComplaint' => '不允许修改',
            ])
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
            ->putJson(self::URL.'/'.$event->id, [
                'version' => 0,
                'chiefComplaint' => '冲突版本',
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_非法风险等级返回422(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create(['version' => 0]);

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$event->id, [
                'version' => 0,
                'riskLevel' => 'VERY_HIGH',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_目标机构不存在返回422(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create(['version' => 0]);

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$event->id, [
                'version' => 0,
                'targetOrgId' => '999999',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_主诉超长返回422(): void
    {
        $viewer = User::factory()->create();
        $event = EmsEvent::factory()->create(['version' => 0]);

        $this->actingAs($viewer, 'api')
            ->putJson(self::URL.'/'.$event->id, [
                'version' => 0,
                'chiefComplaint' => str_repeat('长', 501),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
