<?php

namespace Tests\Feature\Simhub;

use App\Models\WrnWarning;
use App\Services\Vehicle\VehicleAlarmSyncService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 车载设备报警（模拟器 M-07，主系统调用模拟器接口文档 §5.7）。
 *
 * 重点覆盖：
 * - 拉取→落 wrn_warning，source=DEVICE（§5.7 要求 SIMHUB_DEVICE，
 *   但库 CHECK 约束仅允许 RULE/DEVICE/HIS/MANUAL，红线禁改库——假设 A12，
 *   SIMHUB 来源以 description 前缀 '[SIMHUB]' 留痕），不改变患者临床状态；
 * - severity 映射 HIGH→MAJOR、MEDIUM→MINOR（假设 A3）；
 * - alarmCode + alarmAt 幂等去重（§5.7 / §6），重复轮询不产生重复台账；
 * - 降级：外部不可用 → 200 + 已落库报警 + degraded=true，不 500（§7.2）。
 */
class SimhubAlarmSyncTest extends SimhubTestCase
{
    private const ENDPOINT = '/internal/v1/devices/alarms?vehicleCode=120-01';

    private function fakeAlarms(mixed $body, int $status = 200): void
    {
        $tokenBody = $this->tokenResponse();
        Http::fake(function (Request $request) use ($tokenBody, $body, $status) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response($body, $status);
        });
    }

    private function alarmPayload(): array
    {
        // 真实报文形态（2026-11-06 联调取证）：data 为文档A §3.5 统一分页对象
        return ['code' => 0, 'message' => 'success', 'data' => [
            'list' => [
                ['alarmCode' => 'SPO2_LOW', 'alarmLevel' => 'HIGH', 'alarmMessage' => '血氧饱和度低于 90%', 'alarmAt' => '2026-11-05 08:01:00'],
                ['alarmCode' => 'HR_HIGH', 'alarmLevel' => 'MEDIUM', 'alarmMessage' => '心率过快', 'alarmAt' => '2026-11-05 08:02:00'],
            ],
            'total' => 2, 'page' => 1, 'pageSize' => 50,
        ]];
    }

    public function test_拉取报警并落库映射正确(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeAlarms($this->alarmPayload());

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk()
            ->assertJsonPath('data.degraded', false)
            ->assertJsonCount(2, 'data.list');

        $this->assertSame(2, WrnWarning::query()->where('source', VehicleAlarmSyncService::SOURCE)->count());
        $this->assertSame('DEVICE', WrnWarning::query()->where('trigger_metric', 'SPO2_LOW')->value('source'));

        $spo2 = WrnWarning::query()->where('trigger_metric', 'SPO2_LOW')->firstOrFail();
        $this->assertSame('MAJOR', $spo2->severity->value);    // HIGH→MAJOR（假设 A3）
        $this->assertSame('OTHER', $spo2->category->value);    // 假设 A4
        $this->assertSame('血氧饱和度低于 90%', $spo2->warning_name);
        $this->assertStringContainsString('[SIMHUB][120-01]', $spo2->description);
        $this->assertSame('2026-11-05 08:01:00', $spo2->triggered_at->format('Y-m-d H:i:s'));

        $hr = WrnWarning::query()->where('trigger_metric', 'HR_HIGH')->firstOrFail();
        $this->assertSame('MINOR', $hr->severity->value);      // MEDIUM→MINOR（假设 A3）
    }

    public function test_重复轮询幂等去重不产生重复台账(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeAlarms($this->alarmPayload());

        $this->getJson(self::ENDPOINT);
        $this->getJson(self::ENDPOINT);

        // alarmCode + alarmAt 幂等（§6）：两次轮询仍只有 2 条
        $this->assertSame(2, WrnWarning::query()->where('source', VehicleAlarmSyncService::SOURCE)->count());
    }

    public function test_外部不可用降级返回已落库报警(): void
    {
        config(['services.simhub.retry_times' => 0]);

        // 注意：Http::fake 是合并而非替换（先注册的优先），降级场景必须用
        // 单个 fake + 调用计数实现「第一次成功、之后 500」
        // 报警时间用当前时刻附近：降级兜底只返回 1 小时内已落库报警
        $tokenBody = $this->tokenResponse();
        $alarmsCallCount = 0;
        $payload = ['code' => 0, 'message' => 'success', 'data' => [
            'list' => [
                ['alarmCode' => 'SPO2_LOW', 'alarmLevel' => 'HIGH', 'alarmMessage' => '血氧饱和度低于 90%', 'alarmAt' => now()->subMinutes(10)->format('Y-m-d H:i:s')],
                ['alarmCode' => 'HR_HIGH', 'alarmLevel' => 'MEDIUM', 'alarmMessage' => '心率过快', 'alarmAt' => now()->subMinutes(8)->format('Y-m-d H:i:s')],
            ],
            'total' => 2, 'page' => 1, 'pageSize' => 50,
        ]];
        Http::fake(function (Request $request) use ($tokenBody, $payload, &$alarmsCallCount) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }
            $alarmsCallCount++;

            // 第一次成功落库，之后模拟器 500
            return $alarmsCallCount === 1
                ? Http::response($payload)
                : Http::response(['code' => 500, 'message' => '服务内部错误'], 500);
        });

        $this->getJson(self::ENDPOINT);

        $response = $this->getJson(self::ENDPOINT);

        // §7.2：列表页外部不可用 → 200 + 旧数据 + degraded=true，不 500
        $response->assertOk()->assertJsonPath('data.degraded', true);
        $this->assertNotSame([], $response->json('data.list'));
    }

    public function test_残缺报文缺幂等键跳过不中断整批(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $this->fakeAlarms(['code' => 0, 'data' => [
            'list' => [
                ['alarmLevel' => 'HIGH', 'alarmMessage' => '缺 alarmCode'],
                ['alarmCode' => 'HR_HIGH', 'alarmLevel' => 'MEDIUM', 'alarmMessage' => '心率过快', 'alarmAt' => '2026-11-05 08:02:00'],
            ],
            'total' => 2, 'page' => 1, 'pageSize' => 50,
        ]]);

        $response = $this->getJson(self::ENDPOINT);

        $response->assertOk();
        $this->assertSame(1, WrnWarning::query()->where('source', VehicleAlarmSyncService::SOURCE)->count());
    }
}
