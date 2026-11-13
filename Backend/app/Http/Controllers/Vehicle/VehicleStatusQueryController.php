<?php

namespace App\Http\Controllers\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicle\VehicleIdRequest;
use App\Services\Vehicle\SimHubVehicleStatusQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 车辆状态实时查询（SimHub G-03 GET，主系统调用模拟器接口文档 §5.3）。
 */
class VehicleStatusQueryController extends Controller
{
    public function __construct(
        private readonly SimHubVehicleStatusQueryService $statusQuery,
    ) {}

    public function show(VehicleIdRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->statusQuery->get($request->validated('id')));
    }
}