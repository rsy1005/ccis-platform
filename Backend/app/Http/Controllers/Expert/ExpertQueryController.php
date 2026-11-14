<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\ExpertListRequest;
use App\Http\Requests\Expert\ExpertOperationLogRequest;
use App\Services\Expert\ExpertDetailService;
use App\Services\Expert\ExpertListService;
use App\Services\Expert\ExpertOperationLogQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class ExpertQueryController extends Controller
{
    public function __construct(
        private readonly ExpertListService $listService,
        private readonly ExpertDetailService $detailService,
        private readonly ExpertOperationLogQueryService $logQueryService,
    ) {}

    /**
     * 专家列表。
     */
    public function index(ExpertListRequest $request): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success(
            '查询成功',
            $this->listService->list($request->filters(), $pagination['pageNum'], $pagination['pageSize'])
        );
    }

    /**
     * 专家详情。
     */
    public function show(string $id): JsonResponse
    {
        return Result::success('查询成功', $this->detailService->show($id));
    }
 
    /**
     * 专家操作日志。
     */
    public function operationLogs(ExpertOperationLogRequest $request): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success(
            '查询成功',
            $this->logQueryService->list($request->keyword(), $pagination['pageNum'], $pagination['pageSize'])
        );
    }
}
