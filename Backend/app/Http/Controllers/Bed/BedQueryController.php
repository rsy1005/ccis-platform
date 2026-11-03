<?php

namespace App\Http\Controllers\Bed;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bed\BedStatsRequest;
use App\Services\Bed\BedStatsQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 床位监控-查询接口（接口文档 3.4）。
 *
 * Controller 只负责接收请求、调用 Service、返回统一结果；
 * 统计口径与过滤逻辑全部在 BedStatsQueryService。
 */
class BedQueryController extends Controller
{
    public function __construct(
        private readonly BedStatsQueryService $bedStats,
    ) {}

    /** 获取床位总览统计（接口文档 4.3.1）。 */
    public function stats(BedStatsRequest $request): JsonResponse
    {
        $data = $this->bedStats->stats($request->validated());

        return Result::success('获取成功', $data);
    }
}
