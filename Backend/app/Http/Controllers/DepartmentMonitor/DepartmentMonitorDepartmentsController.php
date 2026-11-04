<?php

namespace App\Http\Controllers\DepartmentMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorDepartmentsRequest;
use App\Services\DepartmentMonitor\DepartmentMonitorDepartmentsService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 科室运行概况查询（接口文档 02 §4.2.3）。
 */
class DepartmentMonitorDepartmentsController extends Controller
{
    public function __construct(
        private readonly DepartmentMonitorDepartmentsService $service,
    ) {}

    /**
     * GET /api/v1/department-monitor/departments
     */
    public function index(DepartmentMonitorDepartmentsRequest $request): JsonResponse
    {
        return Result::success(data: $this->service->handle($request));
    }
}