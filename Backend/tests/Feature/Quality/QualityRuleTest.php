<?php

namespace Tests\Feature\Quality;

use App\Models\QualityIssue;
use App\Models\QualityRule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * /api/v1/quality/rules — 质控规则与规则引擎（接口文档 06 §4.3）。
 */
class QualityRuleTest extends TestCase
{
    use DatabaseTransactions;

    private const BASE = '/api/v1/quality/rules';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::BASE)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_指标目录可获取(): void
    {
        $headers = $this->authHeaders();

        $response = $this->getJson(self::BASE.'/metrics', $headers)
            ->assertStatus(200)
            ->assertJsonPath('code', 0);

        $metrics = collect($response->json('data'))->pluck('metric')->all();

        $this->assertContains('total_issue_count', $metrics);
        $this->assertContains('open_issue_count', $metrics);
        $this->assertContains('resolved_ratio', $metrics);
    }

    public function test_新增规则成功并归一化条件(): void
    {
        $headers = $this->authHeaders();

        $this->postJson(self::BASE, [
            'name' => '未关闭问题数监控',
            'severity' => 'WARNING',
            'condition' => ['metric' => 'open_issue_count', 'operator' => 'gte', 'value' => 50],
            'remark' => '演示规则',
        ], $headers)
            ->assertStatus(201)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.name', '未关闭问题数监控')
            ->assertJsonPath('data.severity', 'WARNING')
            ->assertJsonPath('data.condition.metric', 'open_issue_count')
            ->assertJsonPath('data.condition.operator', 'gte')
            ->assertJsonPath('data.enabled', 1);

        $this->assertDatabaseHas('quality_rules', [
            'name' => '未关闭问题数监控',
            'severity' => 'WARNING',
            'enabled' => 1,
        ]);
    }

    public function test_非法指标或操作符返回422(): void
    {
        $headers = $this->authHeaders();

        $this->postJson(self::BASE, [
            'name' => '非法指标规则',
            'severity' => 'REMIND',
            'condition' => ['metric' => 'not_a_metric', 'operator' => 'gt', 'value' => 1],
        ], $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10005);

        $this->postJson(self::BASE, [
            'name' => '非法操作符规则',
            'severity' => 'REMIND',
            'condition' => ['metric' => 'standard_count', 'operator' => 'like', 'value' => 1],
        ], $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10005);
    }

    public function test_严重度非法返回422(): void
    {
        $headers = $this->authHeaders();

        $this->postJson(self::BASE, [
            'name' => '严重度非法规则',
            'severity' => 'FATAL',
            'condition' => ['metric' => 'standard_count', 'operator' => 'gt', 'value' => 0],
        ], $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_停用规则试跑返回409(): void
    {
        $headers = $this->authHeaders();

        $id = (int) $this->postJson(self::BASE, [
            'name' => '停用试跑规则',
            'severity' => 'REMIND',
            'condition' => ['metric' => 'standard_count', 'operator' => 'gte', 'value' => 0],
        ], $headers)->json('data.id');

        $this->putJson(self::BASE."/$id/enabled", ['enabled' => 0], $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.enabled', 0);

        $this->postJson(self::BASE."/$id/dry-run", [], $headers)
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);

        $this->postJson(self::BASE."/$id/execute", [], $headers)
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_执行命中自动登记问题且防重复(): void
    {
        $headers = $this->authHeaders();

        $id = (int) $this->postJson(self::BASE, [
            'name' => '命中建单规则',
            'severity' => 'WARNING',
            'condition' => ['metric' => 'standard_count', 'operator' => 'gte', 'value' => 0],
        ], $headers)->json('data.id');

        // 第一次执行：命中 → 自动登记 RULE 来源问题
        $first = $this->postJson(self::BASE."/$id/execute", [], $headers)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '执行完成')
            ->assertJsonPath('data.status', 'SUCCESS')
            ->assertJsonPath('data.matched', true)
            ->assertJsonPath('data.runType', 'MANUAL');

        $issueId = $first->json('data.issueId');

        $this->assertNotNull($issueId);
        $this->assertDatabaseHas('quality_issues', [
            'id' => $issueId,
            'source' => 'RULE',
            'rule_id' => $id,
            'status' => 'PENDING',
        ]);

        // 第二次执行：命中但存在未关闭的触发问题 → 跳过建单（issueId 不变且不新增）
        $second = $this->postJson(self::BASE."/$id/execute", [], $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.matched', true);

        $this->assertSame($issueId, $second->json('data.issueId'));

        // 试跑只统计不落问题
        $dryRun = $this->postJson(self::BASE."/$id/dry-run", [], $headers)
            ->assertStatus(200)
            ->assertJsonPath('msg', '试跑完成')
            ->assertJsonPath('data.matched', true);

        $this->assertNull($dryRun->json('data.issueId'));

        // 执行记录列表：至少三条（两次 execute + 一次 dry-run）
        $this->getJson(self::BASE."/$id/runs?pageNum=1&pageSize=10", $headers)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', fn ($total) => $total >= 3);
    }

    public function test_不存在规则返回404(): void
    {
        $headers = $this->authHeaders();

        $this->postJson(self::BASE.'/99999999/dry-run', [], $headers)
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_枚举口径(): void
    {
        $this->assertSame('REMIND', QualityRule::SEVERITY_REMIND);
        $this->assertSame('MANUAL', \App\Models\QualityRuleRun::TYPE_MANUAL);
        $this->assertSame('SUCCESS', \App\Models\QualityRuleRun::STATUS_SUCCESS);
        $this->assertSame('RESOLVED', QualityIssue::STATUS_RESOLVED);
    }
}
