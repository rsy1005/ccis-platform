<?php

namespace Tests\Feature\DutyQueue;

use App\Models\SysDutyQueue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.27 值班队列维护。
 *
 * 重点：范围唯一、人员可用性、班次整体替换、停用前的待接单校验、
 * 启停幂等与启用时的再次唯一校验。
 */
class DutyQueueCommandTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/duty-queues';

    public function test_未登录新增返回401(): void
    {
        $this->postJson(self::URL, [])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_新增队列返回保存结果并写入班次(): void
    {
        [$org, $dept, $doctor] = $this->fixture();

        $response = $this->actingAs($this->makeUser(), 'api')
            ->postJson(self::URL, $this->createPayload($org->id, $dept->id, $doctor->id));

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '创建成功')
            ->assertJsonPath('data.name', '急诊科值班')
            ->assertJsonPath('data.confirmLimitMinutes', 30)
            ->assertJsonPath('data.shiftCount', 2)
            ->assertJsonPath('data.enabled', true);

        $queue = SysDutyQueue::query()->where('name', '急诊科值班')->firstOrFail();

        $this->assertSame(2, $queue->shifts()->count());
        $this->assertSame((string) $queue->id, $response->json('data.id'));
    }

    public function test_缺队列名称返回422(): void
    {
        [$org, $dept, $doctor] = $this->fixture();

        $payload = $this->createPayload($org->id, $dept->id, $doctor->id);
        unset($payload['name']);

        $this->actingAs($this->makeUser(), 'api')
            ->postJson(self::URL, $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_来源范围非法返回422(): void
    {
        [$org, $dept, $doctor] = $this->fixture();

        $payload = $this->createPayload($org->id, $dept->id, $doctor->id);
        $payload['source'] = 'UNKNOWN';

        $this->actingAs($this->makeUser(), 'api')
            ->postJson(self::URL, $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_同范围已有启用队列返回409(): void
    {
        [$org, $dept, $doctor] = $this->fixture();
        $this->makeQueue($org, $dept, ['source' => 'GRASSROOTS', 'enabled' => true]);

        $this->actingAs($this->makeUser(), 'api')
            ->postJson(self::URL, $this->createPayload($org->id, $dept->id, $doctor->id))
            ->assertStatus(409)
            ->assertJsonPath('code', 40009);
    }

    public function test_班次结束时间早于开始时间返回422(): void
    {
        [$org, $dept, $doctor] = $this->fixture();

        $payload = $this->createPayload($org->id, $dept->id, $doctor->id);
        $payload['shifts'] = [[
            'shiftType' => 'DAY',
            'startAt' => '2026-11-10 20:00:00',
            'endAt' => '2026-11-10 08:00:00',
            'userIds' => [(string) $doctor->id],
        ]];

        $this->actingAs($this->makeUser(), 'api')
            ->postJson(self::URL, $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_兜底医生不存在返回404(): void
    {
        [$org, $dept, $doctor] = $this->fixture();

        $payload = $this->createPayload($org->id, $dept->id, $doctor->id);
        $payload['fallbackDoctorId'] = '999999999';

        $this->actingAs($this->makeUser(), 'api')
            ->postJson(self::URL, $payload)
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_当班人员不存在返回404(): void
    {
        [$org, $dept, $doctor] = $this->fixture();

        $payload = $this->createPayload($org->id, $dept->id, $doctor->id);
        $payload['shifts'][0]['userIds'] = ['999999999'];

        $this->actingAs($this->makeUser(), 'api')
            ->postJson(self::URL, $payload)
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_停用账号作为当班人员返回422(): void
    {
        [$org, $dept, $doctor] = $this->fixture();
        $disabled = $this->makeUser(['status' => 'DISABLED']);

        $payload = $this->createPayload($org->id, $dept->id, $doctor->id);
        $payload['shifts'][0]['userIds'] = [(string) $disabled->id];

        $this->actingAs($this->makeUser(), 'api')
            ->postJson(self::URL, $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_不传班次修改时保留原有班次(): void
    {
        [$org, $dept, $doctor] = $this->fixture();
        $queue = $this->makeQueue($org, $dept, ['source' => 'ALL']);
        $this->makeShift($queue, [$doctor->id]);

        $payload = $this->createPayload($org->id, $dept->id, $doctor->id);
        unset($payload['shifts'], $payload['source']);
        $payload['name'] = '改名后的队列';

        $this->actingAs($this->makeUser(), 'api')
            ->putJson(self::URL.'/'.$queue->id, $payload)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.name', '改名后的队列')
            ->assertJsonPath('data.shiftCount', 1);

        $this->assertSame(1, $queue->shifts()->count());
    }

    public function test_传班次修改时整体替换(): void
    {
        [$org, $dept, $doctor] = $this->fixture();
        $queue = $this->makeQueue($org, $dept, ['source' => 'ALL']);
        $this->makeShift($queue, [$doctor->id]);

        $payload = $this->createPayload($org->id, $dept->id, $doctor->id);

        $this->actingAs($this->makeUser(), 'api')
            ->putJson(self::URL.'/'.$queue->id, $payload)
            ->assertStatus(200)
            ->assertJsonPath('data.shiftCount', 2);

        $this->assertSame(2, $queue->shifts()->count());
    }

    public function test_修改不存在的队列返回404(): void
    {
        [$org, $dept, $doctor] = $this->fixture();

        $this->actingAs($this->makeUser(), 'api')
            ->putJson(self::URL.'/999999999', $this->createPayload($org->id, $dept->id, $doctor->id))
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_停用存在待接单会诊的队列返回409(): void
    {
        [$org, $dept, $doctor] = $this->fixture();
        $queue = $this->makeQueue($org, $dept);
        $this->makeConsultation([
            'queue_id' => $queue->id,
            'status' => 'WAITING',
            'assignment_status' => 'PENDING',
        ]);

        $this->actingAs($this->makeUser(), 'api')
            ->putJson(self::URL.'/'.$queue->id.'/status', ['enabled' => false])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_停用无待接单的队列成功(): void
    {
        [$org, $dept] = $this->fixture();
        $queue = $this->makeQueue($org, $dept);

        $this->actingAs($this->makeUser(), 'api')
            ->putJson(self::URL.'/'.$queue->id.'/status', ['enabled' => false])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.enabled', false);

        $this->assertFalse((bool) $queue->refresh()->enabled);
    }

    public function test_启用时同范围已有启用队列返回409(): void
    {
        [$org, $dept] = $this->fixture();
        $this->makeQueue($org, $dept, ['source' => 'ALL', 'enabled' => true]);
        $disabled = $this->makeQueue($org, $dept, ['source' => 'ALL', 'enabled' => false]);

        $this->actingAs($this->makeUser(), 'api')
            ->putJson(self::URL.'/'.$disabled->id.'/status', ['enabled' => true])
            ->assertStatus(409)
            ->assertJsonPath('code', 40009);
    }

    public function test_重复启用按幂等返回(): void
    {
        [$org, $dept] = $this->fixture();
        $queue = $this->makeQueue($org, $dept, ['enabled' => true]);

        $this->actingAs($this->makeUser(), 'api')
            ->putJson(self::URL.'/'.$queue->id.'/status', ['enabled' => true])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('msg', '队列已处于启用状态');
    }

    /**
     * @return array{0: \App\Models\OrgOrganization, 1: \App\Models\OrgDepartment, 2: \App\Models\User}
     */
    private function fixture(): array
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $doctor = $this->makeUser([
            'name' => '李四',
            'org_id' => $org->id,
            'dept_id' => $dept->id,
        ]);

        return [$org, $dept, $doctor];
    }

    /**
     * @return array<string, mixed>
     */
    private function createPayload(int $orgId, int $deptId, int $doctorId): array
    {
        return [
            'name' => '急诊科值班',
            'orgId' => (string) $orgId,
            'deptId' => (string) $deptId,
            'source' => 'GRASSROOTS',
            'confirmLimitMinutes' => 30,
            'fallbackDoctorId' => (string) $doctorId,
            'adminUserIds' => [(string) $doctorId],
            'shifts' => [
                [
                    'shiftType' => 'DAY',
                    'startAt' => '2026-11-10 08:00:00',
                    'endAt' => '2026-11-10 20:00:00',
                    'userIds' => [(string) $doctorId],
                ],
                [
                    'shiftType' => 'NIGHT',
                    'startAt' => '2026-11-10 20:00:00',
                    'endAt' => '2026-11-11 08:00:00',
                    'userIds' => [(string) $doctorId],
                ],
            ],
        ];
    }
}
