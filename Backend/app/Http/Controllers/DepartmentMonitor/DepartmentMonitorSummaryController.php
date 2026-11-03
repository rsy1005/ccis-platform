<?php

namespace App\Http\Controllers\DepartmentMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorSummaryRequest;
use App\Services\DepartmentMonitor\DepartmentMonitorSummaryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 科室监控查询（接口文档 02 §4.2）。
 */
class DepartmentMonitorSummaryController extends Controller
{
    public function __construct(
        private readonly DepartmentMonitorSummaryService $summaryService,
    ) {}

    /**
     * GET /api/v1/department-monitor/summary
     */
    public function summary(DepartmentMonitorSummaryRequest $request): JsonResponse
    {
        return Result::success(data: $this->summaryService->handle($request));
    }
}
