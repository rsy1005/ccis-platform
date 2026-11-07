<?php

namespace Tests\Feature\Simhub;

use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;
use App\Models\PatPatient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 120 派车单同步（模拟器 T-02，主系统调用模拟器接口文档 §5.10）。
 *
 * 重点覆盖（§5.10 红线）：
 * - ext_task_no 幂等（§6），新建时 source=EXT_120；
 * - taskStatus 1:1 映射；
 * - 重同步时 120 镜像字段（call_time/address/status/ext_payload）原值覆盖，
 *   本地字段（task_no/ambulance_id/event_id/patient_id）永不触碰（§9 自测 #13）；
 * - 轮询只拉未完结状态；全量对齐包含完结单。
 */
class SimhubDispatchTaskSyncTest extends SimhubTestCase
{
    private function service(): \App\Services\Vehicle\DispatchTaskSyncService
    {
        return app(\App\Services\Vehicle\DispatchTaskSyncService::class);
    }

    private function fakeTasks(): void
    {
        $tokenBody = $this->tokenResponse();
        $allTasks = [
            ['taskNo' => 'TSK20261105001', 'serialNo' => '12026114201', 'callTime' => '2026-11-05 07:15:00', 'caller' => '王先生', 'callerPhone' => '17335685910', 'address' => '城关镇人民路 128 号', 'condition' => '胸痛', 'conditionDetail' => '突发压榨性胸痛 2 小时', 'taskStatus' => 'PENDING'],
            ['taskNo' => 'TSK20261105002', 'serialNo' => '12026114202', 'callTime' => '2026-11-05 07:20:00', 'caller' => '李女士', 'callerPhone' => '16000000000', 'address' => '解放路 9 号', 'condition' => '外伤', 'conditionDetail' => '车祸伤', 'taskStatus' => 'TRANSPORTING'],
            ['taskNo' => 'TSK20261105003', 'serialNo' => '12026114203', 'callTime' => '2026-11-05 07:25:00', 'caller' => '张先生', 'callerPhone' => '17000000000', 'address' => '建设路 5 号', 'condition' => '中风', 'conditionDetail' => '疑似脑卒中', 'taskStatus' => 'COMPLETED'],
        ];

        Http::fake(function (Request $request) use ($tokenBody, $allTasks) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            // T-02 语义：taskStatus 过滤，不传拉全部
            // （Illuminate Http Client Request 非 Symfony Request，查询参数从 URL 解析）
            parse_str((string) parse_url((string) $request->url(), PHP_URL_QUERY), $query);
            $status = $query['taskStatus'] ?? null;
            $list = $status !== null
                ? array_values(array_filter($allTasks, fn (array $t) => $t['taskStatus'] === $status))
                : $allTasks;

            return Http::response(['code' => 0, 'data' => [
                'list' => $list,
                'total' => count($list),
                'page' => 1,
                'pageSize' => 100,
            ]]);
        });
    }

    public function test_轮询同步未完结任务并正确映射(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeTasks();

        $result = $this->service()->syncUnfinished();

        // PENDING/TRANSPORTING 各命中一次（未完结状态集合内）
        $this->assertSame(2, $result['synced']);

        $task = EmsDispatchTask::query()->where('ext_task_no', 'TSK20261105001')->firstOrFail();
        $this->assertSame('EXT_120', $task->source);
        $this->assertSame('PENDING', $task->status);
        $this->assertSame('2026-11-05 07:15:00', $task->call_time->format('Y-m-d H:i:s'));
        $this->assertSame('城关镇人民路 128 号', $task->address);
        // serialNo/caller 等无独立列，入 ext_payload（假设 A9）
        $this->assertSame('12026114201', $task->ext_payload['simhub']['serialNo']);
        $this->assertSame('王先生', $task->ext_payload['simhub']['caller']);
        $this->assertNotNull($task->task_no);
        $this->assertNotNull($task->synced_at);

        // 完结单不在未完结轮询范围内
        $this->assertNull(EmsDispatchTask::query()->where('ext_task_no', 'TSK20261105003')->first());
    }

    public function test_重同步120字段原值覆盖且本地字段不动(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeTasks();

        // 预置一条本地已补全的 EXT_120 记录（本地补过 ambulance/event/patient、改过地址）。
        // 库上有真实外键：ambulance_id/event_id/patient_id 必须指向存在的父行。
        $event = EmsEvent::query()->create(['occurred_at' => '2026-11-05 07:10:00']);
        // pat_patient.patient_no / name NOT NULL（只读探查确认），编号需避开共享库存量
        $patient = PatPatient::query()->create(['patient_no' => 'SIMTEST'.uniqid(), 'name' => 'SimHub 测试患者']);
        $local = EmsDispatchTask::query()->create([
            'task_no' => 'DT20261105LOC01',
            'ext_task_no' => 'TSK20261105002',
            'source' => 'EXT_120',
            'ambulance_id' => $this->vehicleId,
            'event_id' => $event->id,
            'patient_id' => $patient->id,
            'status' => 'DISPATCHED',
            'call_time' => '2000-01-01 00:00:00',
            'address' => '本地误改的地址',
        ]);

        $this->service()->syncUnfinished();

        $local->refresh();
        // 120 镜像字段原值覆盖（§9 自测 #13）
        $this->assertSame('TRANSPORTING', $local->status);
        $this->assertSame('2026-11-05 07:20:00', $local->call_time->format('Y-m-d H:i:s'));
        $this->assertSame('解放路 9 号', $local->address);
        // 本地字段永不触碰（§5.10 红线）
        $this->assertSame('DT20261105LOC01', $local->task_no);
        $this->assertSame($this->vehicleId, $local->ambulance_id);
        $this->assertSame($event->id, $local->event_id);
        $this->assertSame($patient->id, $local->patient_id);
    }

    public function test_收养既有管线EXT120行不落两行(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeTasks();

        // 决策 R1：远程库既有管线的 EXT_120 行把模拟器 taskNo 直接放在 task_no
        // （ext_task_no 存 120 中心编码），如存量行 id 7101（task_no=TSK…、ext_task_no=120-20261104-1002）。
        // 同步应按 task_no 收养该行（EXT_120 限定），镜像字段覆盖、状态跟随模拟器，
        // 但 task_no/ext_task_no 原值保留，同一模拟器任务不落两行。
        $legacy = EmsDispatchTask::query()->create([
            'task_no' => 'TSK20261105002',
            // 编号用不存在的 120 中心编码：真实存量行 7101 占用 120-20261104-1002
            'ext_task_no' => '120-20261104-7777',
            'source' => 'EXT_120',
            'status' => 'DISPATCHED',
            'call_time' => '2000-01-01 00:00:00',
            'address' => '旧地址',
        ]);

        $this->service()->syncUnfinished();

        $legacy->refresh();
        $this->assertSame('TRANSPORTING', $legacy->status);
        $this->assertSame('2026-11-05 07:20:00', $legacy->call_time->format('Y-m-d H:i:s'));
        $this->assertSame('解放路 9 号', $legacy->address);
        $this->assertSame('TSK20261105002', $legacy->task_no); // 既有编号不动
        $this->assertSame('120-20261104-7777', $legacy->ext_task_no);
        $this->assertSame('2026-11-05 07:20:00', $legacy->ext_payload['simhub']['callTime']); // 报文已并入
        // 不落两行：既有管线口径下唯一一行由 task_no 承载模拟器编号，
        // 不会另立 ext_task_no=模拟器 taskNo 的第二行
        $this->assertSame(0, EmsDispatchTask::query()->where('ext_task_no', 'TSK20261105002')->count());
        $this->assertSame(1, EmsDispatchTask::query()->where('task_no', 'TSK20261105002')->count());
    }

    public function test_MANUAL行撞模拟器编号不被收养(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeTasks();

        // 决策 R1 附注：存量 MANUAL 行（id 7102/7104/7105）task_no 已占用模拟器编号段
        // （TSK20261106xxx），同步绝不能收养/覆盖本地手工单；120 镜像另落新行，
        // task_no 由本地生成避免撞 task_no 唯一索引。
        $manual = EmsDispatchTask::query()->create([
            'task_no' => 'TSK20261105001', // 与模拟器任务同号
            'source' => 'MANUAL',
            'status' => 'PENDING',
            'call_time' => '2000-01-01 00:00:00',
            'address' => '本地手工单',
        ]);

        $this->service()->syncUnfinished();

        $manual->refresh();
        // 手工单完全不受同步影响
        $this->assertSame('PENDING', $manual->status);
        $this->assertSame('本地手工单', $manual->address);
        $this->assertNull($manual->ext_task_no);
        // 120 镜像独立落行，编号本地生成
        $mirror = EmsDispatchTask::query()->where('ext_task_no', 'TSK20261105001')->firstOrFail();
        $this->assertSame('EXT_120', $mirror->source);
        $this->assertNotSame('TSK20261105001', $mirror->task_no);
    }

    public function test_全量对齐包含完结单(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeTasks();

        $result = $this->service()->syncAll();

        // 不带状态过滤，3 条全部入库（含 COMPLETED）
        $this->assertSame(3, $result['synced']);
        $completed = EmsDispatchTask::query()->where('ext_task_no', 'TSK20261105003')->firstOrFail();
        $this->assertSame('COMPLETED', $completed->status);
    }

    public function test_重复同步幂等不产生重复任务(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeTasks();

        $this->service()->syncUnfinished();
        $this->service()->syncUnfinished();

        // 远程测试库为共享库（存在其他团队的 EXT_120 存量行），只统计本测试的两条
        $this->assertSame(2, EmsDispatchTask::query()
            ->whereIn('ext_task_no', ['TSK20261105001', 'TSK20261105002'])
            ->count());
    }

    public function test_未知状态不覆盖本地状态(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $tokenBody = $this->tokenResponse();
        Http::fake(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 0, 'data' => ['list' => [
                ['taskNo' => 'TSK20261105X01', 'callTime' => '2026-11-05 07:30:00', 'address' => '未知状态地址', 'taskStatus' => 'MYSTERY'],
            ], 'total' => 1, 'page' => 1, 'pageSize' => 100]]);
        });

        $this->service()->syncUnfinished();

        $task = EmsDispatchTask::query()->where('ext_task_no', 'TSK20261105X01')->firstOrFail();
        // 未知 taskStatus 不映射 → 落默认 PENDING，不写入脏状态
        $this->assertSame('PENDING', $task->status);
    }
}
