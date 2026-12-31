<?php

namespace Tests\Feature\Quality;

use App\Models\QualityIssue;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * /api/v1/quality/statistics — 质控统计与导出（接口文档 06 §4.4）。
 */
class QualityStatisticsTest extends TestCase
{
    use DatabaseTransactions;

    private const BASE = '/api/v1/quality/statistics';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::BASE.'/overview')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    /**
     * 造两条问题：一条已处理（RESOLVED）、一条待处置（PENDING）。
     *
     * @return array<string, mixed> 统计可断言的种子信息
     */
    private function seedIssues(): array
    {
        $operator = User::factory()->create();
        $mark = uniqid('STAT_');

        QualityIssue::create([
            'issue_no' => 'QI-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -6)),
            'title' => '统计已处理样例'.$mark,
            'dept' => '统计科室A_'.$mark,
            'handler' => '统计责任人甲_'.$mark,
            'source' => 'MANUAL',
            'status' => 'RESOLVED',
            'created_by' => $operator->id,
            'created_by_name' => $operator->name,
        ]);

        QualityIssue::create([
            'issue_no' => 'QI-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -6)),
            'title' => '统计待处置样例'.$mark,
            'dept' => '统计科室B_'.$mark,
            'handler' => '统计责任人乙_'.$mark,
            'source' => 'RULE',
            'status' => 'PENDING',
            'created_by' => $operator->id,
            'created_by_name' => $operator->name,
        ]);

        return ['mark' => $mark];
    }

    public function test_总览指标结构与口径(): void
    {
        $headers = $this->authHeaders();
        $seed = $this->seedIssues();

        $response = $this->getJson(self::BASE.'/overview', $headers)
            ->assertStatus(200)
            ->assertJsonPath('code', 0);

        foreach (['totalIssues', 'openIssues', 'resolvedIssues', 'resolvedRatio', 'overdueIssues', 'ruleTriggered', 'avgResolveMinutes', 'ruleMatchCount'] as $key) {
            $this->assertArrayHasKey($key, $response->json('data'));
        }

        $this->assertGreaterThanOrEqual(2, (int) $response->json('data.totalIssues'));
        $this->assertGreaterThanOrEqual(1, (int) $response->json('data.resolvedIssues'));
        $this->assertGreaterThanOrEqual(1, (int) $response->json('data.ruleTriggered'));

        unset($seed);
    }

    public function test_科室维度包含种子科室(): void
    {
        $headers = $this->authHeaders();
        $seed = $this->seedIssues();

        $rows = $this->getJson(self::BASE.'/departments', $headers)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->json('data');

        $depts = collect($rows)->pluck('dept')->all();

        $this->assertContains('统计科室A_'.$seed['mark'], $depts);
        $this->assertContains('统计科室B_'.$seed['mark'], $depts);

        foreach ($rows as $row) {
            $this->assertArrayHasKey('totalIssues', $row);
            $this->assertArrayHasKey('resolvedRatio', $row);
        }
    }

    public function test_医生维度分页与筛选(): void
    {
        $headers = $this->authHeaders();
        $seed = $this->seedIssues();
        $keyword = '统计责任人甲_'.$seed['mark'];

        $this->getJson(self::BASE.'/doctors?pageNum=1&pageSize=10&keyword='.$keyword, $headers)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.total', fn ($total) => $total >= 1);

        $this->getJson(self::BASE.'/doctors?pageNum=1&pageSize=10&keyword='.urlencode($keyword), $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.list.0.handler', $keyword);
    }

    public function test_导出为CSV流式下载(): void
    {
        $headers = $this->authHeaders();
        $seed = $this->seedIssues();

        $response = $this->get(self::BASE.'/export', $headers)
            ->assertStatus(200);

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        // 带 BOM，Excel 直接打开不乱码
        $this->assertStringStartsWith("\xEF\xBB\xBF", $response->getContent());
        $this->assertStringContainsString('问题编号', $response->getContent());

        unset($seed);
    }
}
