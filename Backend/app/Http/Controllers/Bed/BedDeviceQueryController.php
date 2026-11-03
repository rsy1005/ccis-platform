<?php

namespace App\Http\Controllers\Bed;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bed\BedDeviceListRequest;
use App\Services\Bed\BedDeviceQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 床位监控-绑定设备查询接口（接口文档 3.4）。
 *
 * Controller 只负责接收请求、调用 Service、返回统一结果；
 * 床位存在性校验、过滤与命名映射全部在 BedDeviceQueryService。
 */
class BedDeviceQueryController extends Controller
{
    public function __construct(
        private readonly BedDeviceQueryService $bedDevices,
    ) {}

    /** 获取床位绑定设备列表（接口文档 4.3.8）。 */
    public function devices(string $id, BedDeviceListRequest $request): JsonResponse
    {
        // validated() 已含显式传入的分页参数，paginationData() 补齐默认值
        $data = $this->bedDevices->listByBed($id, $request->validated() + $request->paginationData());

        return Result::success('获取成功', $data);
    }
}
