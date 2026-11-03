<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationParticipantListRequest;
use App\Services\Consultation\ConsultationParticipantListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊参与人查询接口（接口文档 01 §4.3.10）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationParticipantQueryController extends Controller
{
    public function __construct(
        private readonly ConsultationParticipantListService $listService,
    ) {}

    /**
     * 4.3.10 会诊参与人列表。
     */
    public function index(ConsultationParticipantListRequest $request, int $id): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success('获取成功', $this->listService->paginate(
            $id,
            $pagination['pageNum'],
            $pagination['pageSize']
        ));
    }
}
