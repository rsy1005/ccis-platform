<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\DepartmentMonitorFixtures;
use Tests\TestCase;

/**
 * GET /api/v1/department-monitor/alert-categories — 分类预警统计（接口文档 02 §4.2.2）。
 */
class DepartmentMonitorAlertCategoriesTest extends TestCase
{
    use DatabaseTransactions;
    use DepartmentMonitorFixtures;

    private const URL = '/api/v1/department-monitor/alert-categories';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_默认返回固定三项(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $this->makeDept($org);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.list.0.key', 'LAB_CRITICAL')
            ->assertJsonPath('data.list.1.key', 'VASOACTIVE')
            ->assertJsonPath('data.list.2.key', 'VITAL_NEWS');
    }

    public function test_待处置与已处置计数正确(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();

        $this->makeWarning($org, $dept, $patient, ['status' => 'PENDING']);
        $this->makeWarning($org, $dept, $patient, [
            'status' => 'HANDLED',
            'handled_at' => now(),
        ]);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.key', 'LAB_CRITICAL')
            ->assertJsonPath('data.list.0.total', 2)
            ->assertJsonPath('data.list.0.handled', 1)
            ->assertJsonPath('data.list.0.pending', 1)
            ->assertJsonPath('data.list.0.pendingTone', 'danger');
    }

    public function test_严重度非危急时色调为警示(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();

        $this->makeWarning($org, $dept, $patient, [
            'category' => 'VASOACTIVE',
            'severity' => 'MAJOR',
            'status' => 'PENDING',
        ]);

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.1.key', 'VASOACTIVE')
            ->assertJsonPath('data.list.1.pending', 1)
            ->assertJsonPath('data.list.1.pendingTone', 'warning');
    }

    public function test_空分类补零且色调为空(): void
    {
        $viewer = User::factory()->create();
        $org = $this->makeOrg();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$org->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.total', 0)
            ->assertJsonPath('data.list.0.pending', 0)
            ->assertJsonPath('data.list.0.pendingTone', null)
            ->assertJsonPath('data.list.0.note', null);
    }

    public function test_按机构过滤(): void
    {
        $viewer = User::factory()->create();
        $orgA = $this->makeOrg();
        $orgB = $this->makeOrg();
        $this->makeWarning($orgA, $this->makeDept($orgA), $this->makePatient());
        $this->makeWarning($orgB, $this->makeDept($orgB), $this->makePatient());

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?orgId='.$orgA->id)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.total', 1);
    }

    public function test_非法统计周期返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?period=1y')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_自定义周期缺开始日期返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?period=custom&endDate=2026-11-05')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_结束日期早于开始日期返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?period=custom&startDate=2026-11-10&endDate=2026-11-01')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_统计跨度超过366天返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?period=custom&startDate=2025-01-01&endDate=2026-02-01')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}