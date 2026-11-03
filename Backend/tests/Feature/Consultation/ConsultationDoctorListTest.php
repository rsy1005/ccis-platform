<?php

namespace Tests\Feature\Consultation;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 4.3.19 可呼医生名录。
 *
 * 重点：只返回启用状态的医生账号、机构/科室/关键字筛选、
 * 当前当班即在线、分页与名称解析。
 */
class ConsultationDoctorListTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations/doctors';

    public function test_未登录获取医生名录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_只返回启用状态的医生账号(): void
    {
        $operator = $this->makeUser();
        $org = $this->makeOrg('华西医院');
        $dept = $this->makeDept($org, '急诊科');

        $doctor = $this->makeUser([
            'name' => '李四',
            'occupation' => 'DOCTOR',
            'job_title' => '主任医师',
            'org_id' => $org->id,
            'dept_id' => $dept->id,
        ]);
        $this->makeUser(['occupation' => 'NURSE', 'org_id' => $org->id]);
        $this->makeUser(['occupation' => 'DOCTOR', 'status' => 'DISABLED']);

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 20)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.userId', (string) $doctor->id)
            ->assertJsonPath('data.list.0.name', '李四')
            ->assertJsonPath('data.list.0.jobTitle', '主任医师')
            ->assertJsonPath('data.list.0.orgId', (string) $org->id)
            ->assertJsonPath('data.list.0.orgName', '华西医院')
            ->assertJsonPath('data.list.0.deptId', (string) $dept->id)
            ->assertJsonPath('data.list.0.deptName', '急诊科')
            ->assertJsonPath('data.list.0.online', false);
    }

    public function test_按机构与科室筛选(): void
    {
        $operator = $this->makeUser();
        $orgA = $this->makeOrg('华西医院');
        $orgB = $this->makeOrg('省人民医院');
        $deptA = $this->makeDept($orgA, '急诊科');
        $deptB = $this->makeDept($orgB, '心内科');

        $doctorA = $this->makeUser([
            'name' => '李四',
            'occupation' => 'DOCTOR',
            'org_id' => $orgA->id,
            'dept_id' => $deptA->id,
        ]);
        $this->makeUser([
            'name' => '王五',
            'occupation' => 'DOCTOR',
            'org_id' => $orgB->id,
            'dept_id' => $deptB->id,
        ]);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'?orgId='.$orgA->id.'&deptId='.$deptA->id)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.userId', (string) $doctorA->id);
    }

    public function test_按姓名关键字筛选(): void
    {
        $operator = $this->makeUser();

        $target = $this->makeUser(['name' => '李四', 'occupation' => 'DOCTOR']);
        $this->makeUser(['name' => '王五', 'occupation' => 'DOCTOR']);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'?keyword=李四')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.userId', (string) $target->id);
    }

    public function test_当前当班医生在线(): void
    {
        $operator = $this->makeUser();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);

        $onDuty = $this->makeUser(['name' => '李四', 'occupation' => 'DOCTOR', 'org_id' => $org->id]);
        $offDuty = $this->makeUser(['name' => '王五', 'occupation' => 'DOCTOR', 'org_id' => $org->id]);

        $queue = $this->makeQueue($org, $dept);
        $this->makeShift($queue, [$onDuty->id]);

        $response = $this->actingAs($operator, 'api')
            ->getJson(self::URL)
            ->assertStatus(200);

        $rows = collect($response->json('data.list'))->keyBy('userId');

        $this->assertTrue($rows[(string) $onDuty->id]['online']);
        $this->assertFalse($rows[(string) $offDuty->id]['online']);
    }

    public function test_分页参数生效(): void
    {
        $operator = $this->makeUser();

        $first = $this->makeUser(['name' => '医生甲', 'occupation' => 'DOCTOR']);
        $second = $this->makeUser(['name' => '医生乙', 'occupation' => 'DOCTOR']);
        $this->makeUser(['name' => '医生丙', 'occupation' => 'DOCTOR']);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'?pageNum=2&pageSize=1')
            ->assertStatus(200)
            ->assertJsonPath('data.pageNum', 2)
            ->assertJsonPath('data.pageSize', 1)
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.list.0.userId', (string) $second->id);

        $this->assertLessThan($second->id, $first->id);
    }

    public function test_pageSize超过上限返回422(): void
    {
        $operator = $this->makeUser();

        $this->actingAs($operator, 'api')
            ->getJson(self::URL.'?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_未配置机构科室时名称返回null(): void
    {
        $operator = $this->makeUser();
        $doctor = $this->makeUser(['occupation' => 'DOCTOR']);

        $this->actingAs($operator, 'api')
            ->getJson(self::URL)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.userId', (string) $doctor->id)
            ->assertJsonPath('data.list.0.orgId', null)
            ->assertJsonPath('data.list.0.orgName', null)
            ->assertJsonPath('data.list.0.deptId', null)
            ->assertJsonPath('data.list.0.deptName', null);
    }
}
