<?php

namespace App\Http\Controllers\DepartmentMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorInterventionsRequest;
use App\Services\DepartmentMonitor\DepartmentMonitorInterventionsService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 待预测与干预记录查询（接口文档 02 §4.2.5）。
 */
class DepartmentMonitorInterventionsController extends Controller
{
    public function __construct(
        private readonly DepartmentMonitorInterventionsService $service,
    ) {}

    /**
     * GET /api/v1/department-monitor/interventions
     */
    public function index(DepartmentMonitorInterventionsRequest $request): JsonResponse
    {
        return Result::success(data: $this->service->handle($request));
    }
}