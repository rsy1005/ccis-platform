<?php

namespace App\Services\Vehicle;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsDispatchNode;
use App\Models\EmsDispatchTask;
use App\Services\Audit\OperationLogService;
use App\Services\Integration\Simhub\SimhubException;
use App\Services\Integration\Simhub\SimhubVehicleClient;
use Carbon\Carbon;

/**
 * 任务节点对账（主系统调用模拟器接口文档 §5.11，模拟器接口 T-12 GET）。
 *
 * 文档依据（§5.11）：
 * - 与主系统 ems_dispatch_node 对账，【只核对不覆盖】——主系统节点由本地操作
 *   产生，模拟器节点是终端视角；两者不一致时以主系统为准，把差异写审计，
 *   不做自动纠正；
 * - node 映射：PATIENT_ONBOARD → START_TRANSPORT，其余 1:1；ACCEPT/COMPLETE
 *   由主系统本地动作产生，模拟器无对应；
 * - occurredAt 是终端本地时间，可能比主系统早（断网续传场景），
 *   对账时容忍 5 分钟偏差。
 */
final class DispatchNodeReconcileService
{
    /** 文档B §5.11：模拟器 node → 本地 ems_dispatch_node.node。 */
    private const NODE_MAP = [
        'DISPATCH' => 'DISPATCH',
        'ARRIVE_SCENE' => 'ARRIVE_SCENE',
        'PATIENT_ONBOARD' => 'START_TRANSPORT',
        'ARRIVE_HOSPITAL' => 'ARRIVE_HOSPITAL',
    ];

    /** 文档B §5.11：occurredAt 容忍偏差。 */
    private const TOLERANCE_SECONDS = 300;

    public function __construct(
        private readonly SimhubVehicleClient $client,
        private readonly OperationLogService $operationLog,
    ) {}

    /**
     * 对账指定本地任务的节点。
     *
     * @return array{taskNo: string, extTaskNo: string, items: list<array{
     *     node: string, localAt: ?string, remoteAt: ?string, verdict: string, skewSeconds: ?int}>,
     *     consistent: bool}
     */
    public function reconcile(int $taskId): array
    {
        $task = EmsDispatchTask::query()->findOrFail($taskId);

        // 对账编号（决策 R1，2026-11-06 联调定稿）：优先 ext_task_no（§6 文档口径）；
        // 既有管线把模拟器 taskNo 直接放在 task_no（ext_task_no 为 120 中心编码）时，
        // 按 §5.10 的 taskNo 格式（TSK 前缀）回退用 task_no 对账；两者都不是模拟器
        // 编号 → 非 120 推送任务，无终端视角，无从对账。
        $extTaskNo = (string) ($task->ext_task_no ?? '');

        if (! str_starts_with($extTaskNo, 'TSK')) {
            $extTaskNo = str_starts_with((string) $task->task_no, 'TSK')
                ? (string) $task->task_no
                : '';
        }

        if ($extTaskNo === '') {
            throw new BusinessException('该任务不是 120 推送任务，无终端任务编号可对账', ResponseCode::DATA_STATE_ERROR);
        }

        $nodes = $this->client->taskNodes($extTaskNo);
        $localNodes = EmsDispatchNode::query()->where('task_id', $task->id)->get()
            ->keyBy(fn (EmsDispatchNode $n) => (string) $n->node);

        $items = [];
        $consistent = true;

        foreach ($nodes as $remote) {
            $remoteNode = (string) ($remote['node'] ?? '');
            $localKey = self::NODE_MAP[$remoteNode] ?? null;

            if ($localKey === null) {
                // 模拟器侧未知节点：只留痕，不映射
                $items[] = ['node' => $remoteNode, 'localAt' => null, 'remoteAt' => $remote['occurredAt'] ?? null, 'verdict' => 'UNKNOWN_REMOTE', 'skewSeconds' => null];
                $consistent = false;

                continue;
            }

            $remoteAt = $this->parse((string) ($remote['occurredAt'] ?? ''));
            $local = $localNodes->get($localKey);

            if ($local === null) {
                $items[] = ['node' => $localKey, 'localAt' => null, 'remoteAt' => $remote['occurredAt'] ?? null, 'verdict' => 'MISSING_LOCAL', 'skewSeconds' => null];
                $consistent = false;

                continue;
            }

            $skew = $local->occurred_at !== null && $remoteAt !== null
                ? $local->occurred_at->diffInSeconds($remoteAt)
                : null;

            // 以主系统为准（§5.11）；偏差超容忍记差异
            $verdict = $skew !== null && $skew > self::TOLERANCE_SECONDS ? 'TIME_SKEW' : 'MATCHED';
            if ($verdict !== 'MATCHED') {
                $consistent = false;
            }

            $items[] = ['node' => $localKey, 'localAt' => $local->occurred_at?->format('Y-m-d H:i:s'), 'remoteAt' => $remote['occurredAt'] ?? null, 'verdict' => $verdict, 'skewSeconds' => $skew];
        }

        // 本地 ACCEPT/COMPLETE：主系统本地动作产生，模拟器无对应（§5.11），不算差异
        foreach (['ACCEPT', 'COMPLETE'] as $localOnly) {
            if ($localNodes->has($localOnly)) {
                $items[] = [
                    'node' => $localOnly,
                    'localAt' => $localNodes->get($localOnly)->occurred_at?->format('Y-m-d H:i:s'),
                    'remoteAt' => null,
                    'verdict' => 'LOCAL_ONLY',
                    'skewSeconds' => null,
                ];
            }
        }

        // 差异写审计（§5.11）：只记录，不自动纠正
        if (! $consistent) {
            $this->operationLog->record('dispatch_sync', 'node_reconcile_diff', [
                'task_id' => $task->id,
                'ext_task_no' => $extTaskNo,
                'diffs' => array_values(array_filter($items, fn (array $i) => $i['verdict'] !== 'MATCHED')),
            ]);
        }

        return [
            'taskNo' => (string) $task->task_no,
            'extTaskNo' => $extTaskNo,
            'items' => $items,
            'consistent' => $consistent,
        ];
    }

    private function parse(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d H:i:s', $value, 'Asia/Shanghai')
            ?: Carbon::parse($value, 'Asia/Shanghai');
    }
}
