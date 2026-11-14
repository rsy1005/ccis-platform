<?php

namespace Tests\Feature\Expert;

use App\Models\ExpertOperationLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/experts/operation-logs — 专家操作日志。
 */
class ExpertOperationLogTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/experts/operation-logs';

    public function test_未登录返回401(): void
    {
        $this->getJson(self::URL)->assertStatus(401)->assertJsonPath('code', 20001);
    }

    public function test_日志列表返回分页结构(): void
    {
        $viewer = User::factory()->create();
        $this->recordLog('王建国', '新增专家', '创建档案并开通账号 expwangjg');

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.pageNum', 1)
            ->assertJsonPath('data.pageSize', 10)
            ->assertJsonStructure([
                'data' => [
                    'pageNum',
                    'pageSize',
                    'total',
                    'list' => [
                        '*' => ['id', 'expertId', 'expertName', 'action', 'detail', 'operator', 'createdAt'],
                    ],
                ],
            ]);
    }

    public function test_关键字过滤日志(): void
    {
        $viewer = User::factory()->create();
        $this->recordLog('李四', '停用专家', '登录账号已同步禁用');
        $this->recordLog('王五', '编辑信息', '姓名 王五');

        $response = $this->actingAs($viewer, 'api')->getJson(self::URL.'?keyword=李四');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.list.0.expertName', '李四');
    }

    public function test_页大小超过上限返回422(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'api')
            ->getJson(self::URL.'?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }

    private function recordLog(string $expertName, string $action, string $detail): void
    {
        ExpertOperationLog::create([
            'expert_id' => 1,
            'expert_name' => $expertName,
            'action' => $action,
            'detail' => $detail,
            'operator' => 'admin',
            'created_at' => now(),
        ]);
    }
}
