<?php

namespace Tests\Feature\DepartmentMonitor;

use App\Models\MonIntervention;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\DepartmentMonitorFixtures;
use Tests\TestCase;

/**
 * POST /api/v1/department-monitor/interventions/{id}/review|archive
 * 干预记录复评 / 归档（接口文档 02 §4.2.6 / §4.2.7）。
 */
class DepartmentMonitorInterventionWorkflowTest extends TestCase
{
    use DatabaseTransactions;
    use DepartmentMonitorFixtures;

    private const URL = '/api/v1/department-monitor/interventions';

    public function test_复评未登录返回401(): void
    {
        $intervention = $this->newIntervention();

        $this->postJson(self::URL.'/'.$intervention->id.'/review', ['version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_复评成功返回已复评且版本递增(): void
    {
        $viewer = User::factory()->create();
        $intervention = $this->newIntervention();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$intervention->id.'/review', ['version' => 0])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '复评成功')
            ->assertJsonPath('data.status', 'REVIEWED')
            ->assertJsonPath('data.version', 1);

        $this->assertSame('REVIEWED', MonIntervention::find($intervention->id)->status->value);
    }

    public function test_复评版本冲突返回409(): void
    {
        $viewer = User::factory()->create();
        $intervention = $this->newIntervention();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$intervention->id.'/review', ['version' => 1])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_复评已归档返回409(): void
    {
        $viewer = User::factory()->create();
        $intervention = $this->newIntervention(['status' => 'ARCHIVED']);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$intervention->id.'/review', ['version' => 0])
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_复评记录不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/999999999/review', ['version' => 0])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_复评缺版本号返回422(): void
    {
        $viewer = User::factory()->create();
        $intervention = $this->newIntervention();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$intervention->id.'/review')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_复评版本号为负返回422(): void
    {
        $viewer = User::factory()->create();
        $intervention = $this->newIntervention();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$intervention->id.'/review', ['version' => -1])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_归档未登录返回401(): void
    {
        $intervention = $this->newIntervention();

        $this->postJson(self::URL.'/'.$intervention->id.'/archive', ['version' => 0])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_归档成功状态落库(): void
    {
        $viewer = User::factory()->create();
        $intervention = $this->newIntervention();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$intervention->id.'/archive', ['version' => 0])
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '归档成功');

        $this->assertSame('ARCHIVED', MonIntervention::find($intervention->id)->status->value);
    }

    public function test_归档版本冲突返回409(): void
    {
        $viewer = User::factory()->create();
        $intervention = $this->newIntervention();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$intervention->id.'/archive', ['version' => 1])
            ->assertStatus(409)
            ->assertJsonPath('code', 30008);
    }

    public function test_归档已归档幂等成功(): void
    {
        $viewer = User::factory()->create();
        $intervention = $this->newIntervention(['status' => 'ARCHIVED']);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/'.$intervention->id.'/archive', ['version' => 0])
            ->assertStatus(200)
            ->assertJsonPath('code', 0);

        $this->assertSame('ARCHIVED', MonIntervention::find($intervention->id)->status->value);
    }

    public function test_归档记录不存在返回404(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL.'/999999999/archive', ['version' => 0])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    /**
     * 造一条最小干预记录（含可关联的机构/科室/患者/入院）。
     *
     * @param  array<string, mixed>  $attributes
     */
    private function newIntervention(array $attributes = []): MonIntervention
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $patient = $this->makePatient();
        $admission = $this->makeAdmission($org, $dept, $patient);

        return $this->makeIntervention($org, $dept, $patient, $admission, $attributes);
    }
}