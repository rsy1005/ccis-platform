<?php

namespace App\Services\Vehicle;

use App\Enums\SyncStatus;
use App\Models\EmsDispatchTask;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Services\Integration\Simhub\SimhubException;
use App\Services\Integration\Simhub\SimhubVehicleClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 120 派车单同步（主系统调用模拟器接口文档 §5.10，模拟器接口 T-02）。
 *
 * 调度口径（§1.3 / §5.10）：30 秒轮询，只拉 PENDING/DISPATCHED/ON_SCENE/TRANSPORTING
 * 等未完结状态；完结单靠一次全量对齐后停止轮询——全量对齐由 syncAll() 提供，
 * 不进常规调度，按需手工触发。
 *
 * 红线（§5.10）：
 * - 终端只读，主系统不得回写派车单；
 * - source=EXT_120 记录，本地只允许补 ambulance_id、event_id、执行节点，
 *   不允许改 taskNo/serialNo/callTime——同步时 120 原始字段原值覆盖（§9 自测 #13）；
 * - 本地字段 ambulance_id/event_id/patient_id 同步永不触碰；
 * - 事件侧（ems_event.call_time/address/chief_complaint）在派车复用（§5.10
 *   引《01》4.2.2 extTaskNo 复用）时写入，不在本同步范围内。
 *
 * 字段落位（§5.10 映射表 + 假设 A9）：
 * - serialNo/caller/callerPhone/condition/conditionDetail 本地无独立列，
 *   连同原始报文入 ext_payload jsonb 的 'simhub' 键，保留既有其他键；
 * - condition/conditionDetail 提升为 ems_event 字段属派车链路，本服务不写。
 */
final class DispatchTaskSyncService
{
    /** 30 秒轮询只拉的未完结状态（§5.10）。 */
    private const UNFINISHED = ['PENDING', 'DISPATCHED', 'ON_SCENE', 'TRANSPORTING'];

    /** taskStatus 1:1 映射（§5.10 状态映射表）。 */
    private const STATUS_MAP = [
        'PENDING' => 'PENDING',
        'DISPATCHED' => 'DISPATCHED',
        'ON_SCENE' => 'ON_SCENE',
        'TRANSPORTING' => 'TRANSPORTING',
        'ARRIVED' => 'ARRIVED',
        'COMPLETED' => 'COMPLETED',
    ];

    public function __construct(private readonly SimhubVehicleClient $client) {}

    /**
     * 常规轮询：只同步未完结状态。
     *
     * @return array{synced: int, failed: list<string>}
     */
    public function syncUnfinished(): array
    {
        $synced = 0;
        $failed = [];

        foreach (self::UNFINISHED as $status) {
            try {
                $synced += $this->pullAndUpsert($status);
            } catch (SimhubException $e) {
                // 降级（§7.2）：单个状态拉取失败记录后继续其余状态，不中断整个轮询
                Log::channel('exception')->error('120 派车单轮询失败', [
                    'task_status' => $status,
                    'simhub_code' => $e->simhubCode,
                    'message' => $e->getMessage(),
                ]);
                $failed[] = $status;
            }
        }

        return ['synced' => $synced, 'failed' => $failed];
    }

    /**
     * 全量对齐（含完结单）：不进调度，按需触发，一次对齐后完结单不再轮询（§5.10）。
     *
     * @return array{synced: int}
     */
    public function syncAll(): array
    {
        return ['synced' => $this->pullAndUpsert(null)];
    }

    /**
     * 按页同步（网关 T-02 路由用，§5.10 路径参数 1:1）：
     * 拉取指定页并逐条落库（只读镜像），返回文档分页外壳。
     *
     * @return array{list: list<array<string, mixed>>, total: int, page: int, pageSize: int}
     */
    public function syncPage(?string $taskStatus, int $page, int $pageSize): array
    {
        $data = $this->client->tasks($taskStatus, $page, $pageSize);
        $list = $data['list'] ?? [];

        foreach ($list as $task) {
            $this->upsert($task);
        }

        return [
            'list' => array_values($list),
            'total' => (int) ($data['total'] ?? 0),
            'page' => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 按 status 分页拉取并落库。分页以 total 判断拉完（§2.4：
     * 不能以「本页为空」作为结束条件）。
     */
    private function pullAndUpsert(?string $taskStatus): int
    {
        $page = 1;
        $pageSize = 100;
        $synced = 0;

        do {
            $data = $this->client->tasks($taskStatus, $page, $pageSize);
            $list = $data['list'] ?? [];
            $total = (int) ($data['total'] ?? 0);

            foreach ($list as $task) {
                if ($this->upsert($task)) {
                    $synced++;
                }
            }

            $page++;
        } while (($page - 1) * $pageSize < $total);

        return $synced;
    }

    /**
     * 单条派车单落库：ext_task_no 幂等（§6）。
     *
     * @return bool 是否有写入（新建或更新）
     */
    private function upsert(array $task): bool
    {
        $taskNo = (string) ($task['taskNo'] ?? '');

        if ($taskNo === '') {
            return false; // 缺幂等键的残缺报文跳过
        }

        $callTimeRaw = (string) ($task['callTime'] ?? '');
        $callTime = $callTimeRaw !== ''
            ? (Carbon::createFromFormat('Y-m-d H:i:s', $callTimeRaw, 'Asia/Shanghai') ?: Carbon::parse($callTimeRaw, 'Asia/Shanghai'))
            : null;

        // 幂等键（决策 R1，2026-11-06 联调定稿）：ext_task_no = 模拟器 taskNo（文档B §6）；
        // 兼容远程库既有管线口径——存量 EXT_120 行把模拟器 taskNo 直接放在 task_no
        // （ext_task_no 存 120 中心编码），按 task_no 收养该类行，同一模拟器任务不落两行；
        // MANUAL 行即便 task_no 与模拟器编号重合也绝不收养（本地手工单不受同步影响）。
        $existing = EmsDispatchTask::query()->where('ext_task_no', $taskNo)->first();

        if ($existing === null) {
            $existing = EmsDispatchTask::query()
                ->where('task_no', $taskNo)
                ->where('source', 'EXT_120')
                ->first();
        }
        $payload = array_merge(
            $existing?->ext_payload ?? [],
            ['simhub' => $task],
        );

        $status = self::STATUS_MAP[(string) ($task['taskStatus'] ?? '')] ?? null;

        if ($existing === null) {
            // task_no 保持本地生成：存量 MANUAL 行已占用模拟器编号段（TSK20261106xxx），
            // 直接用模拟器编号建行会撞 task_no 唯一索引（决策 R1 附注）
            EmsDispatchTask::query()->create([
                'task_no' => CodeGenerator::taskNo(),
                'ext_task_no' => $taskNo,
                'source' => 'EXT_120',
                'status' => $status ?? 'PENDING',
                'call_time' => $callTime,
                'address' => (string) ($task['address'] ?? ''),
                'ext_payload' => $payload,
                'synced_at' => now(),
                'sync_status' => SyncStatus::OK->value,
            ]);

            return true;
        }

        // 已有记录：只更新 120 镜像字段（原值覆盖，§9 自测 #13）；
        // ambulance_id / event_id / patient_id / task_no 永不触碰（§5.10 红线）。
        // 未知状态不覆盖本地状态，只留痕。
        $existing->forceFill([
            'call_time' => $callTime,
            'address' => (string) ($task['address'] ?? ''),
            'ext_payload' => $payload,
            'synced_at' => now(),
            'sync_status' => SyncStatus::OK->value,
        ]);

        if ($status !== null) {
            $existing->status = $status;
        }

        $existing->save();

        return true;
    }
}
