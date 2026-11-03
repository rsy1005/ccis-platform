<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Http\Requests\Org\DepartmentListRequest;
use App\Services\Org\DepartmentDetailService;
use App\Services\Org\DepartmentListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class DepartmentQueryController extends Controller
{
    public function __construct(
        private readonly DepartmentListService $listService,
        private readonly DepartmentDetailService $detailService
    ) {}

    /**
     * 科室列表。
     */
    public function index(
        DepartmentListRequest $request
    ): JsonResponse {
        $pagination = $request->paginationData();
        $data = $this->listService->list(
            $request->filters(),
            $pagination['pageNum'],
            $pagination['pageSize']
        );

        return Result::success(
            '查询成功',
            $data
        );
    }

    /**
     * 科室详情。
     */
    public function show(
        string $id
    ): JsonResponse {
        $data = $this->detailService->show(
            $id
        );

        return Result::success(
            '查询成功',
            $data
        );
    }
}
