<?php

namespace App\Http\Controllers\Device;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\DeviceDetailRequest;
use App\Http\Requests\Device\DeviceListRequest;
use App\Services\Device\DeviceDetailService;
use App\Services\Device\DeviceListService;
use App\Services\Device\DeviceTypeOptionService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 床旁设备查询（接口文档 02 §4.4，只读镜像：无增删改/绑定/解绑入口）。
 */
class DeviceQueryController extends Controller
{
    public function __construct(
        private readonly DeviceListService $listService,
        private readonly DeviceDetailService $detailService,
        private readonly DeviceTypeOptionService $typeOptionService,
    ) {}

    /**
     * GET /api/v1/devices
     */
    public function index(DeviceListRequest $request): JsonResponse
    {
        return Result::success(data: $this->listService->handle($request));
    }

    /**
     * GET /api/v1/devices/type-options
     */
    public function typeOptions(): JsonResponse
    {
        return Result::success(data: $this->typeOptionService->handle());
    }

    /**
     * GET /api/v1/devices/{id}
     */
    public function show(DeviceDetailRequest $request): JsonResponse
    {
        return Result::success(data: $this->detailService->handle((string) $request->route('id')));
    }
}
