<?php

namespace App\Http\Controllers\FiveCenters;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiveCenters\FiveCentersOverviewRequest;
use App\Services\FiveCenters\FiveCentersOverviewService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 五大中心-中心概览查询（接口文档 02 §4.5.1）。
 */
class FiveCentersOverviewController extends Controller
{
    public function __construct(
        private readonly FiveCentersOverviewService $overviewService,
    ) {}

    /**
     * 获取中心概览。
     */
    public function overview(FiveCentersOverviewRequest $request): JsonResponse
    {
        return Result::success(
            '获取成功',
            $this->overviewService->handle((string) $request->validated('code'))
        );
    }
}