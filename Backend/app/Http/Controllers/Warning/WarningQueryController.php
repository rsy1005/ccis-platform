<?php

namespace App\Http\Controllers\Warning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Warning\FocusPatientRequest;
use App\Http\Requests\Warning\WarningDepartmentDetailRequest;
use App\Http\Requests\Warning\WarningDetailRequest;
use App\Http\Requests\Warning\WarningLedgerRequest;
use App\Http\Requests\Warning\WarningOverviewRequest;
use App\Services\Warning\FocusPatientService;
use App\Services\Warning\WarningDepartmentService;
use App\Services\Warning\WarningDetailService;
use App\Services\Warning\WarningLedgerService;
use App\Services\Warning\WarningOverviewService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 院内早期预警查询（接口文档 02 §4.1.1 / §4.1.2 / §4.1.3 / §4.1.5 / §4.2）。
 */
class WarningQueryController extends Controller
{
    public function __construct(
        private readonly WarningOverviewService $overviewService,
        private readonly WarningLedgerService $ledgerService,
        private readonly WarningDetailService $detailService,
        private readonly FocusPatientService $focusPatientService,
        private readonly WarningDepartmentService $departmentService,
    ) {}

    /**
     * GET /api/v1/warnings/overview
     */
    public function overview(WarningOverviewRequest $request): JsonResponse
    {
        return Result::success(data: $this->overviewService->handle($request));
    }

    /**
     * GET /api/v1/warnings
     */
    public function index(WarningLedgerRequest $request): JsonResponse
    {
        return Result::success(data: $this->ledgerService->handle($request));
    }

    /**
     * GET /api/v1/warnings/{id}
     */
    public function show(WarningDetailRequest $request): JsonResponse
    {
        return Result::success(data: $this->detailService->handle((string) $request->route('id')));
    }

    /**
     * GET /api/v1/warnings/focus-patients
     */
    public function focusPatients(FocusPatientRequest $request): JsonResponse
    {
        return Result::success(data: $this->focusPatientService->handle($request));
    }

    /**
     * GET /api/v1/warnings/departments
     */
    public function departments(): JsonResponse
    {
        return Result::success(data: $this->departmentService->departments());
    }

    /**
     * GET /api/v1/warnings/departments/{dept}/detail
     */
    public function departmentDetail(WarningDepartmentDetailRequest $request): JsonResponse
    {
        return Result::success(data: $this->departmentService->detail(
            (int) $request->route('dept'),
            $request,
        ));
    }

    /**
     * GET /api/v1/warnings/departments/{dept}/cameras
     */
    public function departmentCameras(WarningDetailRequest $request): JsonResponse
    {
        return Result::success(data: $this->departmentService->cameras(
            (int) $request->route('dept'),
        ));
    }
}
