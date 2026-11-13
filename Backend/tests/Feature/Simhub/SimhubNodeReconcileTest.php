<?php

namespace Tests\Feature\Simhub;

use App\Models\EmsDispatchNode;
use App\Models\EmsDispatchTask;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 任务节点查询/对账（模拟器 T-12 GET，主系统调用模拟器接口文档 §5.11）。
 *
 * 网关路径对齐文档 §1.3：GET /internal/v1/terminal/tasks/{taskNo}/nodes（X-Service-Token）。
 * 重点覆盖（§5.11）：
 * - 本地有该任务：与 ems_dispatch_node 只核对不覆盖，差异写审计；
 * - node 映射 PATIENT_ONBOARD → START_TRANSPORT，其余 1:1；
 * - occurredAt 容忍 5 分钟偏差；
 * - ACCEPT/COMPLETE 为主系统本地动作产生，记 LOCAL_ONLY 不算差异；
 * - 本地无该任务：透传终端视角节点列表；
 * - 幂等键双口径（决策 R1）：ext_task_no=taskNo 或既有管线 task_no=taskNo（EXT_120）。
 */
class SimhubNodeReconcileTest extends SimhubTestCase
{
    private const ENDPOINT = '/internal/v1/terminal/tasks/%s/nodes';

    private int $taskId = 0;
    private string $taskNo = 'TSK20261105RECON';

    protected function setUp(): void
    {
        parent::setUp();

        $task = EmsDispatchTask::query()->create([
            'task_no' => 'DT20261105RECON1',
            'ext_task_no' => $this->taskNo,
            'source' => 'EXT_120',
            'status' => 'ON_SCENE',
            'call_time' => '2026-11-05 07:15:00',
            'address' => '城关镇人民路 128 号',
        ]);
        $this->taskId = $task->id;

        // 本地节点：DISPATCH 08:00、START_TRANSPORT 08:30、ACCEPT（本地动作）
        EmsDispatchNode::query()->create(['task_id' => $task->id, 'node' => 'DISPATCH', 'occurred_at' => '2026-11-05 08:00:00', 'operator_name' => '调度员A']);
        EmsDispatchNode::query()->create(['task_id' => $task->id, 'node' => 'START_TRANSPORT', 'occurred_at' => '2026-11-05 08:30:00', 'operator_name' => '司机B']);
        EmsDispatchNode::query()->create(['task_id' => $task->id, 'node' => 'ACCEPT', 'occurred_at' => '2026-11-05 08:05:00', 'operator_name' => '医生C']);
    }

    private function fakeNodes(): void
    {
        $tokenBody = $this->tokenResponse();
        Http::fake(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 0, 'data' => [
                'list' => [
                    ['node' => 'DISPATCH', 'occurredAt' => '2026-11-05 08:00:10', 'operator' => '调度员A'],          // 偏差 10s → MATCHED
                    ['node' => 'PATIENT_ONBOARD', 'occurredAt' => '2026-11-05 08:36:00', 'operator' => '司机B'],      // 映射 START_TRANSPORT，偏差 6min → TIME_SKEW
                    ['node' => 'ARRIVE_SCENE', 'occurredAt' => '2026-11-05 08:20:00', 'operator' => '司机B'],         // 本地无 → MISSING_LOCAL
                ],
                'total' => 3, 'page' => 1, 'pageSize' => 50,
            ]]);
        });
    }

    public function test_对账判定正确且不覆盖本地节点(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeNodes();

        $response = $this->getJson(sprintf(self::ENDPOINT, $this->taskNo));

        $response->assertOk()->assertJsonPath('data.consistent', false);

        $items = collect($response->json('data.items'))->keyBy('node');

        $dispatch = $items->get('DISPATCH');
        $this->assertSame('MATCHED', $dispatch['verdict']);
        $this->assertSame(10, $dispatch['skewSeconds']);

        // PATIENT_ONBOARD → START_TRANSPORT（§5.11 映射）
        $transport = $items->get('START_TRANSPORT');
        $this->assertSame('TIME_SKEW', $transport['verdict']);
        $this->assertGreaterThan(300, $transport['skewSeconds']);

        $arrive = $items->get('ARRIVE_SCENE');
        $this->assertSame('MISSING_LOCAL', $arrive['verdict']);

        // ACCEPT 本地动作产生，LOCAL_ONLY 不算差异（§5.11）
        $accept = $items->get('ACCEPT');
        $this->assertSame('LOCAL_ONLY', $accept['verdict']);

        // 只核对不覆盖（§5.11）：本地节点数量不变
        $this->assertSame(3, EmsDispatchNode::query()->where('task_id', $this->taskId)->count());
    }

    public function test_完全一致时consistent为true(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $tokenBody = $this->tokenResponse();
        Http::fake(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 0, 'data' => [
                'list' => [
                    ['node' => 'DISPATCH', 'occurredAt' => '2026-11-05 08:00:30', 'operator' => '调度员A'],
                ],
                'total' => 1, 'page' => 1, 'pageSize' => 50,
            ]]);
        });

        $response = $this->getJson(sprintf(self::ENDPOINT, $this->taskNo));

        $response->assertOk()->assertJsonPath('data.consistent', true);
    }

    public function test_本地无该任务时透传终端视角节点列表(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeNodes();

        // MANUAL 行即便 task_no 撞编号也绝不进入对账（决策 R1：收养/对账限定 EXT_120）
        EmsDispatchTask::query()->create([
            'task_no' => 'TSK20261105PURE1',
            'source' => 'MANUAL',
            'status' => 'PENDING',
            'call_time' => '2026-11-05 09:00:00',
            'address' => '本地手工建单',
        ]);

        $response = $this->getJson(sprintf(self::ENDPOINT, 'TSK20261105PURE1'));

        // 本地无对应 EXT_120 任务 → 透传模拟器节点列表，不做对账
        $response->assertOk();
        $this->assertNull($response->json('data.consistent'));
        $this->assertCount(3, $response->json('data.list'));
    }

    public function test_既有管线编号口径按task_no路由进对账(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeNodes();

        // 决策 R1：既有管线把模拟器 taskNo 放 task_no（ext_task_no 为 120 中心编码），
        // 按 task_no（EXT_120 限定）命中 → 走对账，extTaskNo 回退为该 taskNo。
        EmsDispatchTask::query()->create([
            'task_no' => 'TSK20261105FALLB',
            'ext_task_no' => '120-20261104-7777',
            'source' => 'EXT_120',
            'status' => 'ON_SCENE',
            'call_time' => '2026-11-05 07:15:00',
            'address' => '城关镇人民路 128 号',
        ]);

        $response = $this->getJson(sprintf(self::ENDPOINT, 'TSK20261105FALLB'));

        $response->assertOk();
        $this->assertSame('TSK20261105FALLB', $response->json('data.extTaskNo')); // 回退口径生效
        $this->assertArrayHasKey('items', $response->json('data'));
    }
}
