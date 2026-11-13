<?php

namespace App\Http\Controllers\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicle\VehicleIdRequest;
use App\Services\Vehicle\SimHubMileageQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 车辆里程与工时查询（SimHub G-04，主系统调用模拟器接口文档 §5.5）。
 */
class VehicleMileageQueryController extends Controller
{
    public function __construct(
        private readonly SimHubMileageQueryService $mileageQuery,
    ) {}

    public function show(VehicleIdRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->mileageQuery->get($request->validated('id')));
    }
}
