<?php

namespace App\Http\Controllers\GrassrootsMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrassrootsMonitor\GrassrootsMonitorSummaryRequest;
use App\Services\GrassrootsMonitor\GrassrootsMonitorSummaryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 基层监护汇总-查询接口（接口文档 02 §4.6.1）。
 */
class GrassrootsMonitorSummaryController extends Controller
{
    public function __construct(
        private readonly GrassrootsMonitorSummaryService $summaryService,
    ) {}

    /** 获取基层监护汇总（4.6.1）。 */
    public function summary(GrassrootsMonitorSummaryRequest $request): JsonResponse
    {
        $data = $this->summaryService->summary($request->input('orgId'), $request->input('deptId'));

        return Result::success('获取成功', $data);
    }
}
