<?php

namespace App\Http\Controllers\Api\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quality\QualityIssueCreateRequest;
use App\Http\Requests\Quality\QualityIssueListRequest;
use App\Http\Requests\Quality\QualityIssueProcessRequest;
use App\Services\Quality\IssueCommandService;
use App\Services\Quality\IssueDetailService;
use App\Services\Quality\IssueListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 医疗质控 · 质控看板读接口（接口文档 06 §4.1）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class QualityIssueQueryController extends Controller
{
    public function __construct(
        private readonly IssueListService $listService,
        private readonly IssueDetailService $detailService,
    ) {}

    /**
     * 4.1.1 质控问题列表查询。
     */
    public function index(QualityIssueListRequest $request): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success('获取成功', $this->listService->paginate(
            $request->filters(),
            $pagination['pageNum'],
            $pagination['pageSize']
        ));
    }

    /**
     * 4.1.3 质控问题详情（含整改时间线）。
     */
    public function show(Request $request, int $id): JsonResponse
    {
        return Result::success('获取成功', $this->detailService->detail($id));
    }
}
