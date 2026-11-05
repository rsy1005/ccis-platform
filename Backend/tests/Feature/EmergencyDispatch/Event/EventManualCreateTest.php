<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Enums\Ems\EventSource;
use App\Enums\Ems\EventStatus;
use App\Enums\Ems\RiskLevel;
use App\Models\EmsEvent;
use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * POST /api/v1/events/manual — 手动新增急救事件。
 */
class EventManualCreateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events/manual';

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL, ['extTaskNo' => '123'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_手动新增成功(): void
    {
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'extTaskNo' => '120-MANUAL-SUCCESS-001',
            'riskLevel' => 'HIGH',
            'chiefComplaint' => '胸痛3小时',
            'address' => '测试地址1号',
            'occurredAt' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '创建成功')
            ->assertJsonPath('data.status', EventStatus::ACCEPTED->value)
            ->assertJsonPath('data.source', EventSource::MANUAL->value)
            ->assertJsonPath('data.riskLevel', RiskLevel::HIGH->value)
            ->assertJsonPath('data.version', 0)
            ->assertJsonPath('data.callTime', null);

        $this->assertDatabaseHas('ems_event', [
            'id' => $response->json('data.id'),
            'ext_task_no' => '120-MANUAL-SUCCESS-001',
            'risk_level' => 'HIGH',
            'chief_complaint' => '胸痛3小时',
            'source' => EventSource::MANUAL->value,
            'call_time' => null,
        ]);
    }

    public function test_带目标机构手动新增(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'extTaskNo' => '120-MANUAL-WITH-ORG-002',
            'riskLevel' => 'MEDIUM',
            'chiefComplaint' => '腹痛6小时',
            'targetOrgId' => (string) $org->id,
            'occurredAt' => now()->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.targetOrgId', (string) $org->id)
            ->assertJsonPath('data.targetOrgName', $org->name);
    }

    public function test_任务号必填(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'riskLevel' => 'HIGH',
                'chiefComplaint' => '胸痛',
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_主诉必填(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'extTaskNo' => '120-MANUAL-REQ-CHIEF-003',
                'riskLevel' => 'HIGH',
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_风险等级必填(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'extTaskNo' => '120-MANUAL-REQ-RISK-004',
                'chiefComplaint' => '胸痛',
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_非法风险等级返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'extTaskNo' => '120-MANUAL-INVALID-RISK-005',
                'riskLevel' => 'EXTREME',
                'chiefComplaint' => '胸痛',
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_事发时间格式错误返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'extTaskNo' => '120-MANUAL-FMT-ERR-006',
                'riskLevel' => 'HIGH',
                'chiefComplaint' => '胸痛',
                'occurredAt' => '2026/11/05 09:00',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_事发时间晚于当前时间返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'extTaskNo' => '120-MANUAL-FUTURE-007',
                'riskLevel' => 'HIGH',
                'chiefComplaint' => '胸痛',
                'occurredAt' => now()->addDay()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10005);
    }

    public function test_120任务号重复返回409(): void
    {
        $viewer = User::factory()->create();

        EmsEvent::factory()->create(['ext_task_no' => '120-MANUAL-DUP-001']);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'extTaskNo' => '120-MANUAL-DUP-001',
                'riskLevel' => 'HIGH',
                'chiefComplaint' => '胸痛',
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 30003);
    }

    public function test_目标机构不存在返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'extTaskNo' => '120-MANUAL-ORG-NF-008',
                'riskLevel' => 'HIGH',
                'chiefComplaint' => '胸痛',
                'targetOrgId' => '999999',
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_主诉超过500字符返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'extTaskNo' => '120-MANUAL-LONG-CC-009',
                'riskLevel' => 'HIGH',
                'chiefComplaint' => str_repeat('长', 501), // 超过 500 字符上限
                'occurredAt' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
