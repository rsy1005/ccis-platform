<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationOpinionListRequest;
use App\Services\Consultation\ConsultationOpinionListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊过程意见查询接口（接口文档 01 §4.3.12）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationOpinionQueryController extends Controller
{
    public function __construct(
        private readonly ConsultationOpinionListService $listService,
    ) {}

    /**
     * 4.3.12 过程意见列表。
     */
    public function index(ConsultationOpinionListRequest $request, int $id): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success('获取成功', $this->listService->paginate(
            $id,
            $pagination['pageNum'],
            $pagination['pageSize']
        ));
    }
}
