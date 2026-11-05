<?php

namespace Tests\Feature\EmergencyDispatch\Event;

use App\Enums\Ems\EventStatus;
use App\Enums\Ems\RiskLevel;
use App\Models\EmsEvent;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/events — 急救事件列表查询。
 */
class EventListTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/events';

    public function test_未登录访问返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001)
            ->assertJsonPath('success', false);
    }

    public function test_默认分页查询成功(): void
    {
        $viewer = User::factory()->create();
        // 测试库存在基线数据，断言增量而非绝对值
        $baseline = EmsEvent::query()->count();

        EmsEvent::factory()->count(3)->create([
            'status' => EventStatus::ACCEPTED->value,
        ]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 20)
            ->assertJsonPath('data.total', $baseline + 3);
    }

    public function test_按状态筛选(): void
    {
        $viewer = User::factory()->create();
        EmsEvent::factory()->count(2)->create(['status' => EventStatus::ACCEPTED->value]);
        EmsEvent::factory()->count(3)->create(['status' => EventStatus::CLOSED->value]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?status=CLOSED');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 3);

        foreach ($response->json('data.list') as $item) {
            $this->assertSame('CLOSED', $item['status']);
        }
    }

    public function test_按风险等级筛选(): void
    {
        $viewer = User::factory()->create();
        $baseline = EmsEvent::query()->where('risk_level', RiskLevel::HIGH->value)->count();

        EmsEvent::factory()->count(2)->create(['risk_level' => RiskLevel::HIGH->value]);
        EmsEvent::factory()->count(3)->create(['risk_level' => RiskLevel::LOW->value]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?riskLevel=HIGH');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', $baseline + 2);
    }

    public function test_按目标机构筛选(): void
    {
        $viewer = User::factory()->create();
        $org = OrgOrganization::factory()->create();
        EmsEvent::factory()->count(2)->create(['target_org_id' => $org->id]);
        EmsEvent::factory()->count(3)->create(['target_org_id' => null]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?targetOrgId='.$org->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 2);
    }

    public function test_关键字匹配主诉(): void
    {
        $viewer = User::factory()->create();
        // 用唯一关键字避免命中测试库的基线数据
        $marker = '胸闷'.uniqid();

        EmsEvent::factory()->create(['chief_complaint' => $marker]);
        EmsEvent::factory()->create(['chief_complaint' => '腹痛6小时']);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?keyword='.urlencode($marker));

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 1);
    }

    public function test_分页参数生效(): void
    {
        $viewer = User::factory()->create();
        $baseline = EmsEvent::query()->count();

        EmsEvent::factory()->count(5)->create();

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageNum=2&pageSize=2');

        $response->assertStatus(200)
            ->assertJsonPath('data.pageNum', 2)
            ->assertJsonPath('data.pageSize', 2)
            ->assertJsonPath('data.total', $baseline + 5);

        $this->assertCount(2, $response->json('data.list'));
    }

    public function test_page_size超过上限返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_非法状态枚举返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?status=NOT_A_STATUS')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_返回数据结构完整(): void
    {
        $viewer = User::factory()->create();
        $patient = PatPatient::factory()->create();
        $org = OrgOrganization::factory()->create();
        $event = EmsEvent::factory()->create([
            'patient_id' => $patient->id,
            'target_org_id' => $org->id,
        ]);

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200);
        $this->assertNotEmpty($response->json('data.list'));

        $first = $response->json('data.list')[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('eventNo', $first);
        $this->assertArrayHasKey('status', $first);
        $this->assertArrayHasKey('riskLevel', $first);
        $this->assertArrayHasKey('chiefComplaint', $first);
        $this->assertArrayHasKey('patient', $first);
    }
}
