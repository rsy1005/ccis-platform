<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Http\Requests\Org\DepartmentStatusRequest;
use App\Services\Org\DeleteDepartmentService;
use App\Services\Org\DepartmentStatusService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class DepartmentWorkflowController extends Controller
{
    public function __construct(
        private readonly DepartmentStatusService $statusService,
        private readonly DeleteDepartmentService $deleteService
    ) {}

    /**
     * 停用科室（只置 status=DISABLED，不删记录）。
     */
    public function destroy(
        string $id
    ): JsonResponse {
        $data = $this->deleteService->delete(
            $id
        );

        return Result::success(
            '停用成功',
            $data
        );
    }

    /**
     * 启用/停用科室。
     */
    public function status(
        DepartmentStatusRequest $request,
        string $id
    ): JsonResponse {
        $data = $this->statusService->toggle(
            $id,
            $request->input('status')
        );

        return Result::success(
            '状态切换成功',
            $data
        );
    }
}
