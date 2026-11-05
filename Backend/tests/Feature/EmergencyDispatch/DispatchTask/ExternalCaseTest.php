<?php

namespace Tests\Feature\EmergencyDispatch\DispatchTask;

use App\Models\EmsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/dispatch/external-cases — 120 推送病例查询。
 */
class ExternalCaseTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/dispatch/external-cases';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_缺少查询参数返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_按extTaskNo查询(): void
    {
        $viewer = User::factory()->create();
        $extTaskNo = '120-'.uniqid();

        $event = EmsEvent::factory()->create([
            'ext_task_no' => $extTaskNo,
            'source' => 'EXT_120',
        ]);

        $response = $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?extTaskNo='.urlencode($extTaskNo));

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', (string) $event->id)
            ->assertJsonPath('data.extTaskNo', $extTaskNo)
            ->assertJsonPath('data.sourceSystem', '120')
            ->assertJsonPath('data.readOnly', true);
    }

    public function test_病例不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?extTaskNo=120-not-exists-'.uniqid())
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }
}
