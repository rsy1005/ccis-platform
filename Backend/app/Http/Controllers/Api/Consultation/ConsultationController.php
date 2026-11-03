<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationCreateRequest;
use App\Http\Requests\Consultation\ConsultationListRequest;
use App\Services\Consultation\ConsultationCreateService;
use App\Services\Consultation\ConsultationDetailService;
use App\Services\Consultation\ConsultationListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊（接口文档 01 §4.3）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 * 读写分别在 ListService / CreateService / DetailService 内。
 */
class ConsultationController extends Controller
{
    public function __construct(
        private readonly ConsultationListService $listService,
        private readonly ConsultationCreateService $createService,
        private readonly ConsultationDetailService $detailService,
    ) {}

    /**
     * 4.3.1 会诊单列表查询。
     */
    public function index(ConsultationListRequest $request): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success('获取成功', $this->listService->paginate(
            $request->filters(),
            $pagination['pageNum'],
            $pagination['pageSize']
        ));
    }

    /**
     * 4.3.2 发起远程会诊。
     */
    public function store(ConsultationCreateRequest $request): JsonResponse
    {
        $result = $this->createService->create($request->validatedSnake(), $request->user());

        return Result::success($result['msg'], $result['data']);
    }

    /**
     * 4.3.3 会诊单详情查询。
     */
    public function show(int $id): JsonResponse
    {
        return Result::success('获取成功', $this->detailService->detail($id));
    }
}
