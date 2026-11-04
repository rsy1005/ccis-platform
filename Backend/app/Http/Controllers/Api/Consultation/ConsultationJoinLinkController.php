<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationJoinLinkRequest;
use App\Services\Consultation\ConsultationJoinLinkService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊入会链接接口（接口文档 01 §4.3.9）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationJoinLinkController extends Controller
{
    public function __construct(
        private readonly ConsultationJoinLinkService $joinLinkService,
    ) {}

    /**
     * 4.3.9 获取入会链接。
     */
    public function show(ConsultationJoinLinkRequest $request, int $id): JsonResponse
    {
        $result = $this->joinLinkService->link($id, $request->userId(), $request->user());

        return Result::success('获取成功', $result);
    }
}
