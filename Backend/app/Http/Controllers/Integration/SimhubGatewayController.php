<?php

namespace App\Http\Controllers\Integration;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\EmsAmbulance;
use App\Models\EmsDispatchTask;
use App\Services\Integration\Simhub\SimhubVehicleClient;
use App\Services\Vehicle\DispatchNodeReconcileService;
use App\Services\Vehicle\DispatchTaskSyncService;
use App\Services\Vehicle\TerminalDeviceSyncService;
use App\Services\Vehicle\VehicleAlarmSyncService;
use App\Services\Vehicle\VehicleCameraSyncService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 车载侧适配层网关（主系统调用模拟器接口文档 §5.7~§5.12 六个拉取类接口）。
 *
 * 路径与查询参数严格对齐文档 §1.3 接口清单总表，统一挂在 /internal/v1
 * （服务间调用，X-Service-Token 鉴权，见 routes/internal.php / InternalServiceAuth）：
 *
 * | §   | 路径                                          | 行为（文档口径）                  |
 * |-----|-----------------------------------------------|-----------------------------------|
 * | 5.7 | GET /internal/v1/devices/alarms?vehicleCode=  | 拉取 + 幂等落 wrn_warning          |
 * | 5.8 | GET /internal/v1/videos/cameras?vehicleCode=  | 拉取 + 落 ems_vehicle_device       |
 * | 5.9 | GET /internal/v1/videos/stream?deviceCode=    | 纯代理，时效地址【不落库】          |
 * | 5.10| GET /internal/v1/terminal/tasks?taskStatus=&page=&pageSize= | 拉取 + 落只读镜像 |
 * | 5.11| GET /internal/v1/terminal/tasks/{taskNo}/nodes| 与本地节点只核对不覆盖             |
 * | 5.12| GET /internal/v1/terminal/devices             | 拉取 + 落 ems_vehicle_device       |
 *
 * 上游仍是模拟器的同名接口（SimhubVehicleClient 按文档原路径出向调用）。
 */
final class SimhubGatewayController extends Controller
{
    public function __construct(
        private readonly SimhubVehicleClient $client,
        private readonly VehicleAlarmSyncService $alarmSync,
        private readonly VehicleCameraSyncService $cameraSync,
        private readonly DispatchTaskSyncService $taskSync,
        private readonly DispatchNodeReconcileService $nodeReconcile,
        private readonly TerminalDeviceSyncService $terminalSync,
    ) {}

    /**
     * 5.7 M-07 车载设备报警（文档B §5.7）。
     *
     * 按 vehicleCode 拉取报警并幂等落 wrn_warning（alarmCode+alarmAt 去重）；
     * 外部不可用时降级返回已落库报警 + degraded=true（§7.2），不 500。
     */
    public function alarms(Request $request): JsonResponse
    {
        $vehicleCode = trim((string) $request->query('vehicleCode', ''));

        if ($vehicleCode === '') {
            throw new BusinessException('vehicleCode 不能为空', ResponseCode::PARAM_ERROR);
        }

        $ambulanceId = EmsAmbulance::query()->where('vehicle_code', $vehicleCode)->value('id');

        if ($ambulanceId === null) {
            throw new BusinessException('车辆不存在：'.$vehicleCode, ResponseCode::DATA_NOT_FOUND);
        }

        return Result::success('获取成功', $this->alarmSync->sync((int) $ambulanceId));
    }

    /**
     * 5.8 V-01 摄像头台账（文档B §5.8）。
     *
     * vehicleCode 不传返回全部车辆摄像头（§5.8），按车同步落 ems_vehicle_device。
     */
    public function cameras(Request $request): JsonResponse
    {
        $vehicleCode = trim((string) $request->query('vehicleCode', ''));

        $vehicleIds = null;
        if ($vehicleCode !== '') {
            $ambulanceId = EmsAmbulance::query()->where('vehicle_code', $vehicleCode)->value('id');

            if ($ambulanceId === null) {
                throw new BusinessException('车辆不存在：'.$vehicleCode, ResponseCode::DATA_NOT_FOUND);
            }
            $vehicleIds = [(int) $ambulanceId];
        }

        $this->cameraSync->syncAll($vehicleIds);

        return Result::success('获取成功', ['list' => $this->client->cameras($vehicleCode)]);
    }

    /**
     * 5.9 V-02 实时取流（文档B §5.9）。
     *
     * 纯代理：streamUrl 带时效令牌 10 分钟过期，【不落库】，连同
     * streamExpireAt 一起返回给调用方。
     */
    public function stream(Request $request): JsonResponse
    {
        $deviceCode = trim((string) $request->query('deviceCode', ''));

        if ($deviceCode === '') {
            throw new BusinessException('deviceCode 不能为空', ResponseCode::PARAM_ERROR);
        }

        return Result::success('获取成功', $this->client->stream($deviceCode));
    }

    /**
     * 5.10 T-02 派车任务（文档B §5.10）。
     *
     * 按 taskStatus 分页拉取并落只读镜像（本地字段永不触碰），
     * 返回文档 §3.5 分页外壳。
     */
    public function tasks(Request $request): JsonResponse
    {
        $taskStatus = trim((string) $request->query('taskStatus', ''));
        $page = max(1, (int) $request->query('page', '1'));
        $pageSize = min(200, max(1, (int) $request->query('pageSize', '100'))); // 上限 200（文档A §3.5）

        return Result::success('获取成功', $this->taskSync->syncPage(
            $taskStatus !== '' ? $taskStatus : null,
            $page,
            $pageSize,
        ));
    }

    /**
     * 5.11 T-12 任务节点查询（文档B §5.11）。
     *
     * 本地存在该任务（ext_task_no=taskNo 文档口径，或既有管线
     * task_no=taskNo 的 EXT_120 行，见决策 R1）→ 与 ems_dispatch_node
     * 只核对不覆盖，返回对账判定；本地无该任务 → 透传终端视角节点列表。
     */
    public function taskNodes(string $taskNo): JsonResponse
    {
        $taskId = EmsDispatchTask::query()->where('ext_task_no', $taskNo)->value('id')
            ?? EmsDispatchTask::query()
                ->where('task_no', $taskNo)
                ->where('source', 'EXT_120')
                ->value('id');

        if ($taskId !== null) {
            return Result::success('对账完成', $this->nodeReconcile->reconcile((int) $taskId));
        }

        return Result::success('获取成功', ['list' => $this->client->taskNodes($taskNo)]);
    }

    /**
     * 5.12 C-04 终端台账（文档B §5.12）。
     *
     * 拉取并落 ems_vehicle_device（device_type=TERMINAL、ext_source=SIMHUB）。
     */
    public function terminalDevices(): JsonResponse
    {
        $this->terminalSync->syncAll();

        return Result::success('获取成功', ['list' => $this->client->terminalDevices()]);
    }
}
