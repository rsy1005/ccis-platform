<?php

namespace Tests\Feature\Consultation;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.10 会诊参与人列表。
 *
 * 重点：分页结构、角色排序、软删行不出现、快照字段与角色名称兜底。
 */
class ConsultationParticipantListTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations';

    public function test_未登录查询参与人返回401(): void
    {
        $this->getJson(self::URL.'/1/participants')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_会诊单不存在返回404(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/999999999/participants')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '会诊单不存在');
    }

    public function test_默认分页并返回参与人快照(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $applicant = $this->makeParticipant($consultation, [
            'user_id' => $operator->id,
            'role' => 1,
            'role_name' => '申请人',
            'name' => '张三',
            'org_name' => '成都市急救中心',
            'join_at' => Carbon::parse('2026-10-27 09:40:00'),
            'online' => true,
        ]);
        $doctor = $this->makeParticipant($consultation, [
            'role' => 2,
            'role_name' => '接诊',
            'name' => '李四',
            'org_name' => '华西医院',
            'join_at' => Carbon::parse('2026-10-27 09:44:00'),
            'online' => true,
        ]);

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/participants');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 20)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.list.0.id', (string) $applicant->id)
            ->assertJsonPath('data.list.0.userId', (string) $operator->id)
            ->assertJsonPath('data.list.0.name', '张三')
            ->assertJsonPath('data.list.0.orgName', '成都市急救中心')
            ->assertJsonPath('data.list.0.role', 1)
            ->assertJsonPath('data.list.0.roleName', '申请人')
            ->assertJsonPath('data.list.0.joinAt', '2026-10-27 09:40:00')
            ->assertJsonPath('data.list.0.leaveAt', null)
            ->assertJsonPath('data.list.0.online', true)
            ->assertJsonPath('data.list.0.source', 'LOCAL')
            ->assertJsonPath('data.list.1.id', (string) $doctor->id)
            ->assertJsonPath('data.list.1.role', 2);
    }

    public function test_按角色升序稳定排序(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $this->makeParticipant($consultation, ['role' => 3, 'name' => '参与方']);
        $this->makeParticipant($consultation, ['role' => 1, 'name' => '申请人']);
        $this->makeParticipant($consultation, ['role' => 2, 'name' => '接诊']);

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/participants')
            ->assertStatus(200);

        $this->assertSame([1, 2, 3], array_column($response->json('data.list'), 'role'));
    }

    public function test_软删除的参与人不出现(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $active = $this->makeParticipant($consultation, ['name' => '在会']);
        $removed = $this->makeParticipant($consultation, ['name' => '已移除']);
        $removed->delete();

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/participants')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.id', (string) $active->id);

        $ids = array_column($response->json('data.list'), 'id');
        $this->assertNotContains((string) $removed->id, $ids);
    }

    public function test_指定页码与每页条数(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $this->makeParticipant($consultation, ['role' => 1, 'name' => '第一位']);
        $second = $this->makeParticipant($consultation, ['role' => 2, 'name' => '第二位']);
        $this->makeParticipant($consultation, ['role' => 3, 'name' => '第三位']);

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/participants?pageNum=2&pageSize=1')
            ->assertStatus(200)
            ->assertJsonPath('data.pageNum', 2)
            ->assertJsonPath('data.pageSize', 1)
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.list.0.id', (string) $second->id);
    }

    public function test_角色名称快照为空时按角色码兜底(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $this->makeParticipant($consultation, [
            'role' => 2,
            'role_name' => null,
        ]);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/participants')
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.roleName', '接诊');
    }

    public function test_pageSize超过上限返回422(): void
    {
        $operator = $this->makeUser();
        $consultation = $this->makeConsultation();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'/'.$consultation->id.'/participants?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
