<?php

namespace Tests\Feature\Warning;

use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 预警模块页面级 RBAC（接口文档 02，权限码 warning:overview/ledger/department/focus）。
 */
class WarningPermissionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_无页面权限访问预警台账返回403(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/warnings', $this->authHeadersFor($user))
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_无页面权限访问科室监控返回403(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/warnings/departments', $this->authHeadersFor($user))
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_无页面权限访问重点关注返回403(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/warnings/focus-patients', $this->authHeadersFor($user))
            ->assertStatus(403)
            ->assertJsonPath('code', 20005);
    }

    public function test_ADMIN角色可访问全部预警页面(): void
    {
        $headers = $this->adminHeaders();

        $this->getJson('/api/v1/warnings', $headers)->assertStatus(200);
        $this->getJson('/api/v1/warnings/overview', $headers)->assertStatus(200);
        $this->getJson('/api/v1/warnings/departments', $headers)->assertStatus(200);
        $this->getJson('/api/v1/warnings/focus-patients', $headers)->assertStatus(200);
    }

    public function test_仅科室监控权限不能访问台账与重点关注(): void
    {
        $user = User::factory()->create();
        $this->actingAsWithPermission($user, 'warning:department');

        $headers = $this->authHeadersFor($user);

        $this->getJson('/api/v1/warnings/departments', $headers)->assertStatus(200);
        $this->getJson('/api/v1/warnings', $headers)->assertStatus(403);
        $this->getJson('/api/v1/warnings/focus-patients', $headers)->assertStatus(403);
    }

    public function test_台账权限可访问列表与详情但无权科室监控(): void
    {
        $org = OrgOrganization::factory()->create();
        $dept = OrgDepartment::factory()->create(['org_id' => $org->id]);
        $patient = PatPatient::factory()->create();
        $warning = WrnWarning::factory()->forPatient($patient->id, $org->id, $dept->id)->create();

        $user = User::factory()->create();
        $this->actingAsWithPermission($user, 'warning:ledger');
        $headers = $this->authHeadersFor($user);

        $this->getJson('/api/v1/warnings', $headers)->assertStatus(200);
        $this->getJson("/api/v1/warnings/{$warning->id}", $headers)->assertStatus(200);
        $this->getJson('/api/v1/warnings/departments', $headers)->assertStatus(403);
    }
}
