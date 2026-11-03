<?php

namespace App\Http\Controllers\EmergencyDispatch\DispatchTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\DispatchTask\DispatchTaskListRequest;
use App\Services\EmergencyDispatch\DispatchTask\DispatchTaskDetailService;
use App\Services\EmergencyDispatch\DispatchTask\DispatchTaskListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 调度任务读接口：待派车列表、任务详情。
 */
class DispatchTaskQueryController extends Controller
{
    public function __construct(
        private readonly DispatchTaskListService $listService,
        private readonly DispatchTaskDetailService $detailService,
    ) {}

    public function index(
        DispatchTaskListRequest $request
    ): JsonResponse {
        $data = $this->listService->paginate(
            $request->paginationData(),
            $request->filters()
        );

        return Result::success(
            '查询成功',
            $data
        );
    }

    public function show(
        string $id
    ): JsonResponse {
        $data = $this->detailService->detail(
            $id
        );

        return Result::success(
            '查询成功',
            $data
        );
    }
}
