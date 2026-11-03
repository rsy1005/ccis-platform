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
 * 床位总览统计接口（接口文档 4.3.1）的语义测试。
 *
 * 重点覆盖统计口径：
 *   - 只统计有效床位（is_effective=1）；
 *   - 占用以 bed_admission（status=ACTIVE）为准，出床/转出不占用；
 *   - 预留床位计入总数但不进分项；
 *   - hospitalId / orgId 过滤互不干扰。
 */
class BedStatsTest extends TestCase
{
    use DatabaseTransactions;

    private const ENDPOINT = '/api/v1/beds/stats';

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

    /** 创建机构（org_organization） */
    private function createOrg(string $name = '华西医院'): OrgOrganization
    {
        static $sequence = 0;

        return OrgOrganization::create([
            'org_code' => 'ORG-'.(++$sequence),
            'name' => $name,
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
    }

    /** 创建科室（org_department） */
    private function createDept(OrgOrganization $org, string $name = '急诊科'): OrgDepartment
    {
        return OrgDepartment::create(['org_id' => $org->id, 'name' => $name]);
    }

    /** 创建一张床位（默认挂在独立机构/科室下、有效、空床） */
    private function createBed(array $attributes = []): Bed
    {
        static $sequence = 0;
        $org = $this->createOrg();
        $dept = $this->createDept($org);

        return Bed::create(array_merge([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => 'BED-'.(++$sequence),
            'is_effective' => 1,
            'bed_status' => Bed::STATUS_AVAILABLE,
        ], $attributes));
    }

    /** 给床位补一条入院记录（默认在院） */
    private function admit(Bed $bed, array $attributes = []): BedAdmission
    {
        static $sequence = 0;
        $patient = PatPatient::create([
            'patient_no' => 'PAT-'.(++$sequence),
            'name' => '患者'.$sequence,
        ]);

        return BedAdmission::create(array_merge([
            'admission_no' => 'ADM-'.(++$sequence),
            'bed_id' => $bed->id,
            'patient_id' => $patient->id,
            'org_id' => $bed->org_id,
            'dept_id' => $bed->dept_id,
            'admitted_at' => now(),
            'status' => BedAdmission::STATUS_ACTIVE,
        ], $attributes));
    }

    public function test_未登录_返回401(): void
    {
        // 覆盖 setUp 的登录态：重建应用后以匿名身份请求
        $this->refreshApplication();

        $response = $this->getJson(self::ENDPOINT);

        $response->assertStatus(401);
    }

    public function test_无床位_全部分项为零(): void
    {
        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.totalBeds', 0)
            ->assertJsonPath('data.occupiedCount', 0)
            ->assertJsonPath('data.availableCount', 0)
            ->assertJsonPath('data.cleaningCount', 0)
            ->assertJsonPath('data.maintenanceCount', 0)
            ->assertJsonPath('data.occupancyRate', 0);
    }

    public function test_各状态计数与入住率正确(): void
    {
        $this->createBed(['bed_status' => Bed::STATUS_AVAILABLE]);
        $this->createBed(['bed_status' => Bed::STATUS_AVAILABLE]);
        $this->createBed(['bed_status' => Bed::STATUS_CLEANING]);
        $this->createBed(['bed_status' => Bed::STATUS_MAINTENANCE]);
        $this->createBed(['bed_status' => Bed::STATUS_RESERVED]);

        $occupiedA = $this->createBed(['bed_status' => Bed::STATUS_OCCUPIED]);
        $occupiedB = $this->createBed(['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->admit($occupiedA);
        $this->admit($occupiedB);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.totalBeds', 7)
            ->assertJsonPath('data.occupiedCount', 2)
            ->assertJsonPath('data.availableCount', 2)
            ->assertJsonPath('data.cleaningCount', 1)
            ->assertJsonPath('data.maintenanceCount', 1)
            ->assertJsonPath('data.occupancyRate', round(2 / 7, 3));
    }

    public function test_无效床位不计入统计(): void
    {
        $this->createBed();
        // 权威库语义：is_effective 1 有效 / 2 失效（失效不是 0）
        $this->createBed(['is_effective' => 2, 'bed_status' => Bed::STATUS_OCCUPIED]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.totalBeds', 1)
            ->assertJsonPath('data.occupiedCount', 0);
    }

    public function test_出床记录不构成占用(): void
    {
        $bed = $this->createBed();
        $this->admit($bed, ['status' => BedAdmission::STATUS_DISCHARGED]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.occupiedCount', 0)
            ->assertJsonPath('data.availableCount', 1);
    }

    public function test_转出记录不构成占用(): void
    {
        $bed = $this->createBed();
        $this->admit($bed, ['status' => BedAdmission::STATUS_TRANSFERRED]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.occupiedCount', 0);
    }

    public function test_历史出床记录不影响当前占用计数(): void
    {
        // 部分唯一索引 uk_bed_admission_active_bed 保证每床至多一条 ACTIVE；
        // 这里验证 ACTIVE 之外的历史记录不会被误计为占用
        $bed = $this->createBed();
        $this->admit($bed, ['status' => BedAdmission::STATUS_DISCHARGED]);
        $this->admit($bed, ['status' => BedAdmission::STATUS_ACTIVE]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.occupiedCount', 1);
    }

    public function test_按hospital_id过滤(): void
    {
        $this->createBed();
        $this->createBed();
        $otherOrg = $this->createOrg('省人民医院');
        $this->createBed(['org_id' => $otherOrg->id, 'dept_id' => $this->createDept($otherOrg)->id]);

        $response = $this->getJson(self::ENDPOINT.'?hospitalId='.$otherOrg->id);

        $response->assertOk()
            ->assertJsonPath('data.totalBeds', 1);
    }

    public function test_按org_id过滤(): void
    {
        $this->createBed();
        $otherOrg = $this->createOrg('省人民医院');
        $this->createBed(['org_id' => $otherOrg->id, 'dept_id' => $this->createDept($otherOrg)->id]);

        $response = $this->getJson(self::ENDPOINT.'?orgId='.$otherOrg->id);

        $response->assertOk()
            ->assertJsonPath('data.totalBeds', 1);
    }

    public function test_响应字段与接口文档完全一致(): void
    {
        $bed = $this->createBed();
        $this->admit($bed);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonStructure(['data' => [
                'totalBeds',
                'occupiedCount',
                'availableCount',
                'cleaningCount',
                'maintenanceCount',
                'occupancyRate',
                'updatedAt',
            ]])
            ->assertJsonPath('data.updatedAt', fn (string $value) => preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) === 1);
    }

    public function test_参数类型非法_返回参数错误(): void
    {
        $response = $this->getJson(self::ENDPOINT.'?orgId='.str_repeat('x', 192));

        $response->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
