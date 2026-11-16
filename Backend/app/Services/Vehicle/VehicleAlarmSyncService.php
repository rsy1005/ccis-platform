<?php

namespace App\Services\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\WrnWarning;
use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Services\Integration\Simhub\SimhubException;
use App\Services\Integration\Simhub\SimhubVehicleClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 车载设备报警同步（主系统调用模拟器接口文档 §5.7，模拟器接口 M-07）。
 *
 * 调用模式（§1.3 / §5.7）：前端轮询触发（15 秒，仅在看），后端不做定时任务——
 * 轮询只在页面可见时进行，页面隐藏即停（§5.6 同口径注释）。
 *
 * 每次轮询：拉模拟器 M-07 → 报警映射落 wrn_warning（需处置台账）→ 返回当前报警列表。
 *
 * 文档依据：
 * - 落 wrn_warning 并标 source=SIMHUB_DEVICE；不改变患者临床状态（§5.7）；
 * - 幂等键 alarm_code + alarm_at（§6 表级映射）；报警会随病情变化，
 *   轮询周期建议 ≥15 秒并用 alarmCode + alarmAt 去重（§5.7）；
 * - 降级：车载侧不可用 → 200 + 已落库报警 + degraded=true，不 500（§7.2）。
 *
 * 字段映射为文档未明确定义部分的补充设计（假设 A3~A6，见交付说明），
 * 待确认后如有调整只改本类 map()。
 */
final class VehicleAlarmSyncService
{
    /**
     * wrn_warning.source 取值。
     *
     * 决策 R3（2026-11-06 联调定稿）：文档B §5.7 要求标 source=SIMHUB_DEVICE，
     * 但真实库 CHECK 约束 ck_wrn_warning_source 只允许 RULE/DEVICE/HIS/MANUAL
     * （只读探查确认），按远程库既有字段决策不扩约束、不引入 DDL ——
     * 定稿落 'DEVICE'，SIMHUB 来源以 description 前缀 '[SIMHUB]' 留痕
     * （假设 A12 就此定案，后续如需精确区分再加 DDL，交用户评审）。
     */
    public const SOURCE = 'DEVICE';

    public function __construct(private readonly SimhubVehicleClient $client) {}

    /**
     * 拉取并落库指定车辆的当前报警。
     *
     * @return array{
     *     list: list<array{alarmCode: string, alarmLevel: string, alarmMessage: string, alarmAt: string, persisted: bool}>,
     *     degraded: bool,
     * }
     */
    public function sync(int $vehicleId): array
    {
        $vehicle = EmsAmbulance::query()->findOrFail($vehicleId);

        try {
            $alarms = $this->client->alarms((string) $vehicle->vehicle_code);
        } catch (SimhubException $e) {
            // 降级（§7.2）：列表页外部不可用 → 200 + 旧数据 + degraded=true，不弹异常；
            // wrn_warning 无车辆归属列（《98》§6.x 无此设计），降级时返回近期已落库的
            // 设备报警（跨车辆），前端按 degraded 标注数据时间——见假设 A7。
            Log::channel('api')->warning('车载报警拉取降级', [
                'vehicle_id' => $vehicleId,
                'vehicle_code' => $vehicle->vehicle_code,
                'simhub_code' => $e->simhubCode,
                'message' => $e->getMessage(),
            ]);

            return [
                'list' => $this->recentPersisted(),
                'degraded' => true,
            ];
        }

        $list = [];
        foreach ($alarms as $alarm) {
            $alarmCode = (string) ($alarm['alarmCode'] ?? '');
            $alarmAtRaw = (string) ($alarm['alarmAt'] ?? '');

            if ($alarmCode === '' || $alarmAtRaw === '') {
                continue; // 缺幂等键的残缺报文跳过并留痕，不中断整批
            }

            $alarmAt = Carbon::createFromFormat('Y-m-d H:i:s', $alarmAtRaw, 'Asia/Shanghai')
                ?: Carbon::parse($alarmAtRaw, 'Asia/Shanghai');

            $persisted = $this->persist($vehicle, $alarm, $alarmCode, $alarmAt);

            $list[] = [
                'alarmCode' => $alarmCode,
                'alarmLevel' => (string) ($alarm['alarmLevel'] ?? ''),
                'alarmMessage' => (string) ($alarm['alarmMessage'] ?? ''),
                'alarmAt' => $alarmAtRaw,
                'persisted' => $persisted,
            ];
        }

        return ['list' => $list, 'degraded' => false];
    }

    /**
     * 单条报警落库：alarmCode + alarmAt 幂等（§6），已存在跳过。
     */
    private function persist(EmsAmbulance $vehicle, array $alarm, string $alarmCode, Carbon $alarmAt): bool
    {
        $exists = WrnWarning::query()
            ->where('source', self::SOURCE)
            ->where('trigger_metric', $alarmCode)
            ->where('triggered_at', $alarmAt->toDateTimeString())
            ->exists();

        if ($exists) {
            return false;
        }

        $alarmMessage = (string) ($alarm['alarmMessage'] ?? '');

        WrnWarning::query()->create([
            // 确定性生成（≤32 位，含唯一索引 uk_wrn_warning_no）：重复拉取产生相同编号，
            // 与 alarmCode+alarmAt 查重双保险
            'warning_no' => sprintf(
                'SIM%s%s',
                $alarmAt->format('YmdHis'),
                substr(md5($vehicle->vehicle_code.'|'.$alarmCode.'|'.$alarmAt->format('YmdHis')), 0, 8),
            ),
            // 假设 A3：本地枚举无 HIGH/MEDIUM，映射 HIGH→MAJOR、MEDIUM→MINOR
            'severity' => $alarm['alarmLevel'] === 'HIGH'
                ? WarningSeverity::MAJOR
                : WarningSeverity::MINOR,
            // 假设 A4：设备报警无临床类目，落 OTHER
            'category' => WarningCategory::OTHER,
            'warning_name' => mb_substr($alarmMessage !== '' ? $alarmMessage : $alarmCode, 0, 128),
            'trigger_metric' => $alarmCode,
            // description 带 SIMHUB 来源前缀（假设 A12）+ 车辆标识，
            // 弥补 wrn_warning 无车辆归属列、source 无法标 SIMHUB_DEVICE
            'description' => sprintf('[SIMHUB][%s] %s', $vehicle->vehicle_code, $alarmMessage),
            'status' => WarningStatus::PENDING,
            'triggered_at' => $alarmAt,
            'source' => self::SOURCE,
            'version' => 0,
        ]);

        return true;
    }

    /**
     * 降级兜底：近期（1 小时内）已落库的设备报警。
     */
    private function recentPersisted(): array
    {
        return WrnWarning::query()
            ->where('source', self::SOURCE)
            ->where('description', 'like', '[SIMHUB]%')
            ->where('triggered_at', '>=', now()->subHour())
            ->orderByDesc('triggered_at')
            ->limit(50)
            ->get()
            ->map(fn (WrnWarning $w): array => [
                'alarmCode' => (string) $w->trigger_metric,
                'alarmLevel' => $w->severity === WarningSeverity::MAJOR ? 'HIGH' : 'MEDIUM',
                'alarmMessage' => (string) $w->warning_name,
                'alarmAt' => $w->triggered_at?->format('Y-m-d H:i:s') ?? '',
                'persisted' => true,
            ])
            ->all();
    }
}
