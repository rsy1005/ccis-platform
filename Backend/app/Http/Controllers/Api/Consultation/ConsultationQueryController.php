<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationListRequest;
use App\Services\Consultation\ConsultationDetailService;
use App\Services\Consultation\ConsultationListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 远程会诊读接口（接口文档 01 §4.3）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationQueryController extends Controller
{
    public function __construct(
        private readonly ConsultationListService $listService,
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
            $pagination['pageSize'],
            $request->user()
        ));
    }

    /**
     * 4.3.3 会诊单详情查询。
     *
     * 访问控制与 4.3.28 工作区同一套（参与人 / 管理员可读，其余 403）。
     */
    public function show(Request $request, int $id): JsonResponse
    {
        return Result::success('获取成功', $this->detailService->detail($id, $request->user()));
    }
}
