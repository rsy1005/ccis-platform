<?php

namespace App\Http\Controllers\DepartmentMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorIcuAlertsRequest;
use App\Services\DepartmentMonitor\DepartmentMonitorIcuAlertsService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * ICU 预警筛查列表查询（接口文档 02 §4.2.4）。
 */
class DepartmentMonitorIcuAlertsController extends Controller
{
    public function __construct(
        private readonly DepartmentMonitorIcuAlertsService $service,
    ) {}

    /**
     * GET /api/v1/department-monitor/icu-alerts
     */
    public function index(DepartmentMonitorIcuAlertsRequest $request): JsonResponse
    {
        return Result::success(data: $this->service->handle($request));
    }
}