<?php

namespace App\Http\Controllers\EmergencyDispatch\DispatchTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\DispatchTask\DispatchTaskListRequest;
use App\Http\Requests\EmergencyDispatch\DispatchTask\VehicleOptionListRequest;
use App\Services\EmergencyDispatch\DispatchTask\DispatchTaskDetailService;
use App\Services\EmergencyDispatch\DispatchTask\DispatchTaskListService;
use App\Services\EmergencyDispatch\DispatchTask\VehicleOptionListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 调度任务读接口：待派车列表、任务详情、派车车辆下拉。
 *
 * 任务节点对账（§5.11）已迁至 /internal/v1 车载侧适配层
 * （App\Http\Controllers\Integration\SimhubGatewayController@taskNodes）。
 */
class DispatchTaskQueryController extends Controller
{
    public function __construct(
        private readonly DispatchTaskListService $listService,
        private readonly DispatchTaskDetailService $detailService,
        private readonly VehicleOptionListService $vehicleOptionService,
    ) {}

    public function index(
        DispatchTaskListRequest $request
    ): JsonResponse {
        $data = $this->listService->paginate(
            $request->paginationData(),
            $request->filters()
        );

        return Result::success(
            '查询成功',
            $data
        );
    }

    public function show(
        string $id
    ): JsonResponse {
        $data = $this->detailService->detail(
            $id
        );

        return Result::success(
            '查询成功',
            $data
        );
    }

    public function vehicleOptions(
        VehicleOptionListRequest $request
    ): JsonResponse {
        $data = $this->vehicleOptionService->list(
            [
                'org_id' => $request->orgId(),
                'keyword' => $request->keyword(),
                'limit' => $request->limit(),
            ],
            $request->user()
        );

        return Result::success(
            '查询成功',
            $data
        );
    }
}
