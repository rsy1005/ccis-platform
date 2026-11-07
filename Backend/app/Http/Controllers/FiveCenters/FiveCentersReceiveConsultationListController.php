<?php

namespace App\Http\Controllers\FiveCenters;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiveCenters\FiveCentersReceiveConsultationListRequest;
use App\Services\FiveCenters\FiveCentersReceiveConsultationListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 五大中心-接收会诊列表查询（接口文档 02 §4.5.3）。
 */
class FiveCentersReceiveConsultationListController extends Controller
{
    public function __construct(
        private readonly FiveCentersReceiveConsultationListService $receiveConsultationListService,
    ) {}

    /**
     * 获取接收会诊列表。
     */
    public function list(FiveCentersReceiveConsultationListRequest $request): JsonResponse
    {
        $data = $this->receiveConsultationListService->list(
            array_merge($request->validated(), $request->paginationData())
        );

        return Result::success('获取成功', $data);
    }
}