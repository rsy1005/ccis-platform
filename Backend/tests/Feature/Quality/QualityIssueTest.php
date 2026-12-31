<?php

namespace Tests\Feature\Quality;

use App\Models\QualityIssue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * /api/v1/quality/issues — 质控看板（接口文档 06 §4.1）。
 */
class QualityIssueTest extends TestCase
{
    use DatabaseTransactions;

    private const BASE = '/api/v1/quality/issues';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::BASE)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_登记问题成功并落日志(): void
    {
        $headers = $this->authHeaders();

        $response = $this->postJson(self::BASE, [
            'title' => '护理记录书写不规范',
            'description' => '三份护理记录缺项，需整改',
            'dept' => '急诊科',
            'handler' => '王护士',
            'deadline' => now()->addDays(3)->format('Y-m-d'),
        ], $headers);

        $response->assertStatus(201)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true)
            ->assertJsonPath('msg', '登记成功')
            ->assertJsonPath('data.title', '护理记录书写不规范')
            ->assertJsonPath('data.status', 'PENDING')
            ->assertJsonPath('data.source', 'MANUAL')
            ->assertJsonPath('data.dept', '急诊科')
            ->assertJsonPath('data.handler', '王护士');

        $id = (int) $response->json('data.id');

        $this->assertDatabaseHas('quality_issues', [
            'id' => $id,
            'title' => '护理记录书写不规范',
            'status' => 'PENDING',
            'source' => 'MANUAL',
        ]);

        $this->assertDatabaseHas('quality_issue_logs', [
            'issue_id' => $id,
            'action' => 'CREATE',
        ]);
    }

    public function test_标题缺失或过短返回422(): void
    {
        $headers = $this->authHeaders();

        $this->postJson(self::BASE, ['title' => ''], $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        $this->postJson(self::BASE, ['title' => '短'], $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_截止日期早于今天返回422(): void
    {
        $headers = $this->authHeaders();

        $this->postJson(self::BASE, [
            'title' => '整改超期校验',
            'deadline' => now()->subDay()->format('Y-m-d'),
        ], $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_列表按状态与关键词筛选(): void
    {
        $headers = $this->authHeaders();
        $mark = uniqid('KW_');

        $created = $this->postJson(self::BASE, [
            'title' => '用药核对缺失'.$mark,
            'dept' => 'ICU',
        ], $headers)->assertStatus(201)->json('data.id');

        $this->getJson(self::BASE.'?status=PENDING&keyword='.$mark, $headers)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.total', fn ($total) => $total >= 1);

        $this->getJson(self::BASE.'?status=CLOSED&keyword='.$mark, $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.total', 0);

        $this->getJson(self::BASE.'/'.$created, $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.id', (string) $created)
            ->assertJsonPath('data.logs.0.action', 'CREATE');
    }

    public function test_整改处理流转与非法状态(): void
    {
        $headers = $this->authHeaders();
        $id = (int) $this->postJson(self::BASE, ['title' => '病历归档延迟'], $headers)->json('data.id');

        $this->putJson(self::BASE."/$id/process", [], $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        $this->putJson(self::BASE."/$id/process", ['remark' => '已补充归档材料'], $headers)
            ->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '整改处理成功')
            ->assertJsonPath('data.status', 'RESOLVED')
            ->assertJsonPath('data.processRemark', '已补充归档材料');

        // RESOLVED 不允许再次整改处理（40002 当前状态不可操作 → 409）
        $this->putJson(self::BASE."/$id/process", ['remark' => '重复处理'], $headers)
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_关闭与重开流转(): void
    {
        $headers = $this->authHeaders();
        $id = (int) $this->postJson(self::BASE, ['title' => '抢救车药品效期'], $headers)->json('data.id');

        $this->putJson(self::BASE."/$id/close", [], $headers)
            ->assertStatus(200)
            ->assertJsonPath('msg', '问题已关闭')
            ->assertJsonPath('data.status', 'CLOSED');

        $this->putJson(self::BASE."/$id/close", [], $headers)
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);

        $this->putJson(self::BASE."/$id/reopen", [], $headers)
            ->assertStatus(200)
            ->assertJsonPath('msg', '问题已重开')
            ->assertJsonPath('data.status', 'PROCESSING');

        // PENDING 不允许重开（仅 RESOLVED/CLOSED 可重开）
        $pendingId = (int) $this->postJson(self::BASE, ['title' => '待处置校验'], $headers)->json('data.id');

        $this->putJson(self::BASE."/$pendingId/reopen", [], $headers)
            ->assertStatus(409)
            ->assertJsonPath('code', 40002);
    }

    public function test_不存在的问题返回404(): void
    {
        $headers = $this->authHeaders();

        $this->getJson(self::BASE.'/99999999', $headers)
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_模型枚举口径与迁移默认值一致(): void
    {
        $this->assertSame('PENDING', QualityIssue::STATUS_PENDING);
        $this->assertSame('MANUAL', QualityIssue::SOURCE_MANUAL);
    }
}
