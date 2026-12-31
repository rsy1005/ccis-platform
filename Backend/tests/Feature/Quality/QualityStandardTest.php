<?php

namespace Tests\Feature\Quality;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * /api/v1/quality/standards — 质控标准（接口文档 06 §4.2）。
 */
class QualityStandardTest extends TestCase
{
    use DatabaseTransactions;

    private const BASE = '/api/v1/quality/standards';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::BASE)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    private function payload(string $code): array
    {
        return [
            'code' => $code,
            'name' => '三级查房制度落实率',
            'category' => '诊疗规范',
            'content' => '三级医师查房按制度时限完成并留痕',
            'basis' => '十八项医疗质量安全核心制度',
        ];
    }

    public function test_新增标准成功(): void
    {
        $headers = $this->authHeaders();
        $code = 'QS_'.strtoupper(substr(uniqid(), -6));

        $this->postJson(self::BASE, $this->payload($code), $headers)
            ->assertStatus(201)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '创建成功')
            ->assertJsonPath('data.code', $code)
            ->assertJsonPath('data.enabled', 1);

        $this->assertDatabaseHas('quality_standards', [
            'code' => $code,
            'name' => '三级查房制度落实率',
            'enabled' => 1,
        ]);
    }

    public function test_编码重复返回409(): void
    {
        $headers = $this->authHeaders();
        $code = 'QS_'.strtoupper(substr(uniqid(), -6));

        $this->postJson(self::BASE, $this->payload($code), $headers)->assertStatus(201);

        $this->postJson(self::BASE, $this->payload($code), $headers)
            ->assertStatus(409)
            ->assertJsonPath('code', 30003);
    }

    public function test_编码格式非法返回422(): void
    {
        $headers = $this->authHeaders();

        $this->postJson(self::BASE, $this->payload('qs_lower'), $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_编辑与启停(): void
    {
        $headers = $this->authHeaders();
        $id = (int) $this->postJson(self::BASE, $this->payload('QS_'.strtoupper(substr(uniqid(), -6))), $headers)->json('data.id');

        $this->putJson(self::BASE."/$id", $this->payload('QS_'.strtoupper(substr(uniqid(), -6))), $headers)
            ->assertStatus(200)
            ->assertJsonPath('msg', '更新成功');

        $this->putJson(self::BASE."/$id/enabled", ['enabled' => 0], $headers)
            ->assertStatus(200)
            ->assertJsonPath('msg', '启停成功')
            ->assertJsonPath('data.enabled', 0);

        $this->putJson(self::BASE."/$id/enabled", ['enabled' => 9], $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    public function test_删除被规则引用的标准返回409(): void
    {
        $headers = $this->authHeaders();
        $id = (int) $this->postJson(self::BASE, $this->payload('QS_'.strtoupper(substr(uniqid(), -6))), $headers)->json('data.id');

        $this->deleteJson(self::BASE."/$id", [], $headers)
            ->assertStatus(200)
            ->assertJsonPath('msg', '删除成功');

        // 引用场景：造一条引用该标准的规则后删除应 409（30006 数据关联存在）
        $standardId = (int) $this->postJson(self::BASE, $this->payload('QS_'.strtoupper(substr(uniqid(), -6))), $headers)->json('data.id');

        $this->postJson('/api/v1/quality/rules', [
            'name' => '引用标准规则',
            'severity' => 'REMIND',
            'standardId' => $standardId,
            'condition' => ['metric' => 'standard_count', 'operator' => 'gte', 'value' => 0],
        ], $headers)->assertStatus(201);

        $this->deleteJson(self::BASE."/$standardId", [], $headers)
            ->assertStatus(409)
            ->assertJsonPath('code', 30006);
    }
}
