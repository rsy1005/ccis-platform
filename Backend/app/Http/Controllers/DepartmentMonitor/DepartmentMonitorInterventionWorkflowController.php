<?php

namespace App\Http\Controllers\DepartmentMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorInterventionActionRequest;
use App\Services\DepartmentMonitor\DepartmentMonitorInterventionArchiveService;
use App\Services\DepartmentMonitor\DepartmentMonitorInterventionReviewService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 待预测与干预记录的状态动作：复评 / 归档（接口文档 02 §4.2.6 / §4.2.7）。
 */
class DepartmentMonitorInterventionWorkflowController extends Controller
{
    public function __construct(
        private readonly DepartmentMonitorInterventionReviewService $reviewService,
        private readonly DepartmentMonitorInterventionArchiveService $archiveService,
    ) {}

    /**
     * POST /api/v1/department-monitor/interventions/{id}/review
     */
    public function review(DepartmentMonitorInterventionActionRequest $request): JsonResponse
    {
        return Result::success(
            '复评成功',
            $this->reviewService->review(
                (string) $request->route('id'),
                (int) $request->input('version'),
                $request->user(),
            )
        );
    }

    /**
     * POST /api/v1/department-monitor/interventions/{id}/archive
     */
    public function archive(DepartmentMonitorInterventionActionRequest $request): JsonResponse
    {
        $this->archiveService->archive(
            (string) $request->route('id'),
            (int) $request->input('version'),
            $request->user(),
        );

        return Result::success('归档成功');
    }
}