<?php

namespace App\Http\Controllers\DepartmentMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorAlertCategoriesRequest;
use App\Services\DepartmentMonitor\DepartmentMonitorAlertCategoriesService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 分类预警统计查询（接口文档 02 §4.2.2）。
 */
class DepartmentMonitorAlertCategoriesController extends Controller
{
    public function __construct(
        private readonly DepartmentMonitorAlertCategoriesService $service,
    ) {}

    /**
     * GET /api/v1/department-monitor/alert-categories
     */
    public function index(DepartmentMonitorAlertCategoriesRequest $request): JsonResponse
    {
        return Result::success(data: $this->service->handle($request));
    }
}