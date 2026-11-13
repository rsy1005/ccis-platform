<?php

namespace App\Http\Controllers\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicle\VehicleIdRequest;
use App\Http\Requests\Vehicle\VehicleListRequest;
use App\Http\Requests\Vehicle\VehicleShiftRequest;
use App\Http\Requests\Vehicle\VehicleTrackRequest;
use App\Services\Vehicle\VehicleDetailQueryService;
use App\Services\Vehicle\VehicleDeviceQueryService;
use App\Services\Vehicle\VehicleListQueryService;
use App\Services\Vehicle\VehicleShiftQueryService;
use App\Services\Vehicle\VehicleTrackQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 车辆监控只读接口（接口文档 01 §4.5）。
 *
 * 车载设备报警（§5.7）与实时取流（§5.9）已迁至 /internal/v1 车载侧适配层
 * （App\Http\Controllers\Integration\SimhubGatewayController）。
 */
class VehicleQueryController extends Controller
{
    public function __construct(
        private readonly VehicleListQueryService $listQuery,
        private readonly VehicleDetailQueryService $detailQuery,
        private readonly VehicleShiftQueryService $shiftQuery,
        private readonly VehicleTrackQueryService $trackQuery,
        private readonly VehicleDeviceQueryService $deviceQuery,
    ) {}

    public function list(VehicleListRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->listQuery->list($request));
    }

    public function detail(VehicleIdRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->detailQuery->detail($request->validated('id')));
    }

    public function shifts(VehicleShiftRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->shiftQuery->list(
            $request->validated('id'),
            $request->input('date'),
            $request->input('shiftType'),
        ));
    }

    public function track(VehicleTrackRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->trackQuery->replay($request));
    }

    public function devices(VehicleIdRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->deviceQuery->list($request->validated('id')));
    }
}
