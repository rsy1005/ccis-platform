<?php

namespace Tests\Feature\GrassrootsMonitor;

use App\Models\BedAdmission;
use App\Models\CstConsultation;
use App\Models\DevDevice;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 基层监护汇总（接口文档 4.6.1）的语义测试。
 *
 * 重点：机构口径（存在在院记录）、在线口径（存在 COLLECTING 设备）、
 * severity 分布、feedCount（biz_category=MONITOR 会诊单）与过滤收敛。
 */
class GrassrootsMonitorSummaryTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/grassroots-monitor/summary';

    private function createOrg(string $name, string $type = 'HOSPITAL'): OrgOrganization
    {
        return OrgOrganization::create([
            'org_code' => uniqid('O'),
            'name' => $name,
            'type' => $type,
            'level' => 'CITY',
        ]);
    }

    private function admit(OrgOrganization $org, ?OrgDepartment $dept = null, string $severity = 'STABLE'): BedAdmission
    {
        static $sequence = 0;

        $dept ??= OrgDepartment::create(['org_id' => $org->id, 'name' => '急诊科']);
        $patient = PatPatient::create([
            'patient_no' => uniqid('PAT'),
            'name' => '患者'.$sequence,
            'gender' => PatPatient::GENDER_MALE,
            'age' => 60,
        ]);

        return BedAdmission::create([
            'admission_no' => uniqid('A'),
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'admitted_at' => now(),
            'status' => BedAdmission::STATUS_ACTIVE,
            'severity' => $severity,
        ]);
    }

    private function createDevice(OrgOrganization $org, string $collectionStatus = 'COLLECTING'): DevDevice
    {
        static $sequence = 0;

        return DevDevice::create([
            'device_code' => uniqid('DEV'),
            'name' => '监护仪'.$sequence,
            'device_type' => 'MONITOR',
            'org_id' => $org->id,
            'status' => 'IN_USE',
            'collection_status' => $collectionStatus,
        ]);
    }

    public function test_未登录_返回401(): void
    {
        // 不带 Authorization 头，走 auth:api 中间件 401
        $this->getJson(self::URI)->assertStatus(401);
    }

    public function test_汇总字段与文档口径一致(): void
    {
        $orgA = $this->createOrg('县人民医院');
        $orgB = $this->createOrg('镇卫生院', 'TOWN_HEALTH_CENTER');
        $this->admit($orgA, severity: 'CRITICAL');
        $this->admit($orgA, severity: 'ATTENTION');
        $this->admit($orgB, severity: 'STABLE');
        $this->createDevice($orgA);
        $this->createDevice($orgB, 'STOPPED');
        CstConsultation::create([
            'consult_no' => uniqid('C'),
            'source' => 'GRASSROOTS',
            'biz_category' => 'MONITOR',
        ]);
        CstConsultation::create([
            'consult_no' => uniqid('C'),
            'source' => 'GRASSROOTS',
            'biz_category' => 'CONSULT',
        ]);

        $data = $this->getJson(self::URI, $this->authHeaders())->assertOk()->assertJsonPath('code', 0)->json('data');

        $this->assertSame(2, $data['institutionCount']);
        $this->assertSame(1, $data['onlineCount']);
        $this->assertSame(1, $data['feedCount']);
        $this->assertSame(1, $data['criticalCount']);
        $this->assertSame(1, $data['attentionCount']);
        $this->assertSame(1, $data['stableCount']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $data['updatedAt']);

        $list = collect($data['institutions'])->keyBy('name');
        $county = $list['县人民医院'];
        $this->assertSame((string) $orgA->id, $county['id']);
        $this->assertSame('HOSPITAL', $county['type']);
        $this->assertTrue($county['online']);
        $this->assertSame(2, $county['patientCount']);
        $town = $list['镇卫生院'];
        $this->assertSame('TOWN_HEALTH_CENTER', $town['type']);
        $this->assertFalse($town['online']);
        $this->assertSame(1, $town['patientCount']);
    }

    public function test_org过滤只统计该机构(): void
    {
        $orgA = $this->createOrg('机构A');
        $orgB = $this->createOrg('机构B');
        $this->admit($orgA);
        $this->admit($orgB);

        $data = $this->getJson(self::URI.'?orgId='.$orgA->id, $this->authHeaders())->json('data');

        $this->assertSame(1, $data['institutionCount']);
        $this->assertSame(1, $data['institutions'][0]['patientCount']);
        $this->assertSame((string) $orgA->id, $data['institutions'][0]['id']);
    }

    public function test_dept过滤跨机构记录不串(): void
    {
        $orgA = $this->createOrg('机构A');
        $deptA = OrgDepartment::create(['org_id' => $orgA->id, 'name' => 'ICU']);
        $orgB = $this->createOrg('机构B');
        $this->admit($orgA, $deptA);
        $this->admit($orgB);

        $data = $this->getJson(self::URI.'?deptId='.$deptA->id, $this->authHeaders())->json('data');

        $this->assertSame(1, $data['institutionCount']);
        $this->assertSame((string) $orgA->id, $data['institutions'][0]['id']);
    }

    public function test_无在院记录时机构列表为空(): void
    {
        $data = $this->getJson(self::URI, $this->authHeaders())->assertOk()->json('data');

        $this->assertSame(0, $data['institutionCount']);
        $this->assertSame(0, $data['onlineCount']);
        $this->assertSame(0, $data['criticalCount']);
        $this->assertSame([], $data['institutions']);
    }

    public function test_参数非法_orgId格式错误_返回422(): void
    {
        $this->getJson(self::URI.'?orgId=abc', $this->authHeaders())->assertStatus(422);
        $this->getJson(self::URI.'?deptId=abc', $this->authHeaders())->assertStatus(422);
    }
}
