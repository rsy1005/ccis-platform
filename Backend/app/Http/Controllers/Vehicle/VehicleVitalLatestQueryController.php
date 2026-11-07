<?php

namespace App\Http\Controllers\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicle\VehicleIdRequest;
use App\Services\Vehicle\SimHubVitalLatestQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 车载监护最新一条（SimHub M-01 GET，主系统调用模拟器接口文档 §5.6）。
 */
class VehicleVitalLatestQueryController extends Controller
{
    public function __construct(
        private readonly SimHubVitalLatestQueryService $vitalQuery,
    ) {}

    public function show(VehicleIdRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->vitalQuery->get($request->validated('id')));
    }
}
