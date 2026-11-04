<?php

namespace Tests\Feature\Consultation;

use App\Models\CstParticipant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.11 追加会诊参与人。
 *
 * 重点：只补录 role=3、source=LOCAL；同人同角色只更新快照不新增；
 * 不覆盖会诊室已写行的 source；写服务时间线与审计。
 */
class ConsultationParticipantCreateTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    public function test_未登录追加参与人返回401(): void
    {
        $this->postJson(self::URL.'/1/participants', ['name' => '王五'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->postJson(self::URL.'/999999999/participants', ['name' => '王五'])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_姓名为空返回422(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_姓名为空字符串返回422(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', ['name' => ''])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_userId格式非法返回422(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [
                'userId' => 'abc',
                'name' => '王五',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_指定用户不存在返回404(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [
                'userId' => '999999999',
                'name' => '王五',
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '用户不存在');
    }

    public function test_追加内部用户成功并落库(): void
    {
        $fixture = $this->seedConsultation();
        $guest = $this->makeUser(['name' => '王五', 'org_id' => $fixture['org']->id]);

        $response = $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [
                'userId' => (string) $guest->id,
                'name' => '王五',
                'phone' => '13800001111',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '追加成功')
            ->assertJsonPath('data.consultationId', (string) $fixture['consultation']->id)
            ->assertJsonPath('data.userId', (string) $guest->id)
            ->assertJsonPath('data.name', '王五')
            ->assertJsonPath('data.phone', '13800001111')
            ->assertJsonPath('data.role', 3)
            ->assertJsonPath('data.roleName', '参与方')
            ->assertJsonPath('data.source', 'LOCAL')
            ->assertJsonPath('data.joinAt', null);

        $this->assertNotNull($response->json('data.createdAt'));

        $this->assertDatabaseHas('cst_participant', [
            'consultation_id' => $fixture['consultation']->id,
            'user_id' => $guest->id,
            'role' => 3,
            'role_name' => '参与方',
            'name' => '王五',
            'org_name' => $fixture['org']->name,
            'phone' => '13800001111',
            'source' => 'LOCAL',
            'online' => false,
        ]);
    }

    public function test_追加外部人员不传userId也能落库(): void
    {
        $fixture = $this->seedConsultation();

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [
                'name' => '外院专家',
                'phone' => '13900002222',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.userId', null)
            ->assertJsonPath('data.name', '外院专家');

        $this->assertDatabaseHas('cst_participant', [
            'consultation_id' => $fixture['consultation']->id,
            'user_id' => null,
            'role' => 3,
            'name' => '外院专家',
            'source' => 'LOCAL',
        ]);
    }

    public function test_同用户重复追加只更新快照不新增行(): void
    {
        $fixture = $this->seedConsultation();
        $guest = $this->makeUser(['name' => '王五', 'org_id' => $fixture['org']->id]);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [
                'userId' => (string) $guest->id,
                'name' => '王五',
                'phone' => '13800001111',
            ])
            ->assertStatus(200);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [
                'userId' => (string) $guest->id,
                'name' => '王五（新）',
                'phone' => '13800002222',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', '王五（新）')
            ->assertJsonPath('data.phone', '13800002222');

        $this->assertSame(1, CstParticipant::query()
            ->where('consultation_id', $fixture['consultation']->id)
            ->where('user_id', $guest->id)
            ->where('role', 3)
            ->count());
    }

    public function test_会诊室已写行的source不被覆盖(): void
    {
        $fixture = $this->seedConsultation();
        $guest = $this->makeUser(['name' => '王五', 'org_id' => $fixture['org']->id]);

        $this->makeParticipant($fixture['consultation'], [
            'user_id' => $guest->id,
            'name' => '王五',
            'source' => 'EXTERNAL',
        ]);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [
                'userId' => (string) $guest->id,
                'name' => '王五（补录）',
                'phone' => '13800003333',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.source', 'EXTERNAL')
            ->assertJsonPath('data.name', '王五（补录）');

        $this->assertDatabaseHas('cst_participant', [
            'consultation_id' => $fixture['consultation']->id,
            'user_id' => $guest->id,
            'role' => 3,
            'name' => '王五（补录）',
            'phone' => '13800003333',
            'source' => 'EXTERNAL',
        ]);
    }

    public function test_追加参与人写入服务时间线与审计(): void
    {
        $fixture = $this->seedConsultation();
        $guest = $this->makeUser(['name' => '王五']);

        $this->actingAs($fixture['operator'], 'api')
            ->postJson(self::URL.'/'.$fixture['consultation']->id.'/participants', [
                'userId' => (string) $guest->id,
                'name' => '王五',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('biz_timeline', [
            'owner_type' => 'CONSULTATION',
            'owner_id' => $fixture['consultation']->id,
            'action' => 'NOTE',
            'content' => '追加参与人：王五',
        ]);

        $this->assertDatabaseHas('sys_operation_log', [
            'module' => 'consultation',
            'action' => 'participant_add',
            'result' => 'SUCCESS',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function seedConsultation(): array
    {
        $operator = $this->makeUser();
        $org = $this->makeOrg('华西医院');

        return [
            'operator' => $operator,
            'org' => $org,
            'consultation' => $this->makeConsultation([
                'applicant_id' => $operator->id,
                'target_org_id' => $org->id,
            ]),
        ];
    }
}
