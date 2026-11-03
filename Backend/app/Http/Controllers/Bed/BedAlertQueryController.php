<?php

namespace App\Http\Controllers\Bed;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bed\BedAlertListRequest;
use App\Services\Bed\BedAlertQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 床位监控-告警查询接口（接口文档 3.4）。
 *
 * Controller 只负责接收请求、调用 Service、返回统一结果；
 * 过滤口径与关联取舍全部在 BedAlertQueryService。
 */
class BedAlertQueryController extends Controller
{
    public function __construct(
        private readonly BedAlertQueryService $bedAlerts,
    ) {}

    /** 获取危重事件告警（接口文档 4.3.6）。 */
    public function list(BedAlertListRequest $request): JsonResponse
    {
        $data = $this->bedAlerts->list(array_merge($request->validated(), $request->paginationData()));

        return Result::success('获取成功', $data);
    }
}
