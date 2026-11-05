<?php

namespace Tests\Feature\Bed;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 医院床位汇总（4.3.2）与科室床位汇总（4.3.3）的语义测试。
 *
 * 重点：聚合口径与总览统计一致（有效床位、占用按 ACTIVE 入院）；
 * 名称经关联取得；医院汇总不分页、科室汇总分页。
 */
class BedSummaryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::query()->create([
            'login_name' => 'tester',
            'password_hash' => 'not-used-in-tests',
            'name' => '测试用户',
            'status' => 'ENABLED',
        ]), 'api');
    }

    private function createOrg(string $name, array $attributes = []): OrgOrganization
    {
        static $sequence = 0;

        return OrgOrganization::create(array_merge([
            'org_code' => 'ORG-'.(++$sequence),
            'name' => $name,
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ], $attributes));
    }

    private function createDept(OrgOrganization $org, string $name, array $attributes = []): OrgDepartment
    {
        static $sequence = 0;

        return OrgDepartment::create(array_merge([
            'org_id' => $org->id,
            'name' => $name,
            'code' => 'DEPT-'.(++$sequence),
        ], $attributes));
    }

    private function createBed(int $orgId, ?int $deptId, array $attributes = []): Bed
    {
        static $sequence = 0;

        return Bed::create(array_merge([
            'org_id' => $orgId,
            'dept_id' => $deptId ?? OrgDepartment::create([
                'org_id' => $orgId,
                'name' => '急诊科',
                'code' => 'DEPT-'.uniqid(),
            ])->id,
            'bed_no' => 'B'.(++$sequence),
            'is_effective' => 1,
            'bed_status' => Bed::STATUS_AVAILABLE,
        ], $attributes));
    }

    private function admit(Bed $bed): void
    {
        static $sequence = 0;
        $patient = PatPatient::create([
            'patient_no' => 'PAT-'.(++$sequence),
            'name' => '患者'.$sequence,
        ]);

        BedAdmission::create([
            'admission_no' => 'A'.(++$sequence),
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'org_id' => $bed->org_id,
            'dept_id' => $bed->dept_id,
            'admitted_at' => now(),
            'status' => BedAdmission::STATUS_ACTIVE,
        ]);
    }

    // ---------- 4.3.2 医院床位汇总 ----------

    public function test_医院汇总_聚合字段与文档一致(): void
    {
        $org = $this->createOrg('华西医院');
        $occupiedA = $this->createBed($org->id, null, ['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->admit($occupiedA);
        $occupiedB = $this->createBed($org->id, null, ['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->admit($occupiedB);
        $this->createBed($org->id, null, ['bed_status' => Bed::STATUS_RESERVED]);
        $this->createBed($org->id, null, ['is_effective' => 0]);

        $response = $this->getJson('/api/v1/beds/hospitals');

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 1)
            ->assertJsonCount(1, 'data.list')
            ->assertJsonPath('data.list.0.hospitalId', (string) $org->id)
            ->assertJsonPath('data.list.0.hospitalName', '华西医院')
            ->assertJsonPath('data.list.0.total', 3)
            ->assertJsonPath('data.list.0.occupied', 2)
            ->assertJsonPath('data.list.0.available', 0)
            ->assertJsonPath('data.list.0.occupancyRate', round(2 / 3, 3))
            ->assertJsonPath('data.updatedAt', fn (string $v) => preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v) === 1);
    }

    public function test_医院汇总_关键字按医院名称匹配(): void
    {
        $this->createBed($this->createOrg('华西医院')->id, null);
        $other = $this->createOrg('省人民医院');
        $this->createBed($other->id, null);

        $response = $this->getJson('/api/v1/beds/hospitals?keyword='.urlencode('人民'));

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.hospitalId', (string) $other->id);
    }

    public function test_医院汇总_无床位机构不返回(): void
    {
        $this->createOrg('空机构');

        $this->getJson('/api/v1/beds/hospitals')
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.list');
    }

    // ---------- 4.3.3 科室床位汇总 ----------

    public function test_科室汇总_聚合字段与文档一致(): void
    {
        $org = $this->createOrg('华西医院');
        $dept = $this->createDept($org, '急诊科');
        $this->createBed($org->id, $dept->id);
        $occupied = $this->createBed($org->id, $dept->id, ['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->admit($occupied);
        $this->createBed($org->id, $dept->id, ['bed_status' => Bed::STATUS_RESERVED]);

        $response = $this->getJson('/api/v1/beds/departments');

        $response->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonCount(1, 'data.list')
            ->assertJsonPath('data.list.0.deptId', (string) $dept->id)
            ->assertJsonPath('data.list.0.deptName', '急诊科')
            ->assertJsonPath('data.list.0.hospitalId', (string) $org->id)
            ->assertJsonPath('data.list.0.hospitalName', '华西医院')
            ->assertJsonPath('data.list.0.totalBeds', 3)
            ->assertJsonPath('data.list.0.occupiedCount', 1)
            ->assertJsonPath('data.list.0.reservedCount', 1)
            ->assertJsonPath('data.list.0.availableCount', 1)
            ->assertJsonPath('data.list.0.occupancyRate', round(1 / 3, 3));
    }

    public function test_科室汇总_分页正确(): void
    {
        $org = $this->createOrg('华西医院');
        foreach (['急诊科', 'ICU', '心内科'] as $name) {
            $this->createBed($org->id, $this->createDept($org, $name)->id);
        }

        $this->getJson('/api/v1/beds/departments?pageNum=1&pageSize=2')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonCount(2, 'data.list');

        $this->getJson('/api/v1/beds/departments?pageNum=2&pageSize=2')
            ->assertOk()
            ->assertJsonCount(1, 'data.list');
    }

    public function test_科室汇总_关键字按科室名称匹配(): void
    {
        $org = $this->createOrg('华西医院');
        $this->createBed($org->id, $this->createDept($org, '急诊科')->id);
        $target = $this->createDept($org, '心内科');
        $this->createBed($org->id, $target->id);

        $this->getJson('/api/v1/beds/departments?keyword='.urlencode('心内'))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.deptId', (string) $target->id);
    }

    public function test_科室汇总_按hospital_id过滤(): void
    {
        $orgA = $this->createOrg('华西医院');
        $orgB = $this->createOrg('省人民医院');
        $this->createBed($orgA->id, $this->createDept($orgA, '急诊科')->id);
        $this->createBed($orgB->id, $this->createDept($orgB, 'ICU')->id);

        $this->getJson('/api/v1/beds/departments?hospitalId='.$orgB->id)
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.hospitalName', '省人民医院');
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/v1/beds/hospitals')->assertStatus(401);
        $this->getJson('/api/v1/beds/departments')->assertStatus(401);
    }

    public function test_参数非法_关键字超长_返回参数错误(): void
    {
        $this->getJson('/api/v1/beds/hospitals?keyword='.str_repeat('x', 192))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        $this->getJson('/api/v1/beds/departments?keyword='.str_repeat('x', 192))
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
