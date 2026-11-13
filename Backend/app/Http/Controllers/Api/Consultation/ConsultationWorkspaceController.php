<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Services\Consultation\ConsultationWorkspaceService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 会诊统一工作区接口（接口文档 01 §4.3.28）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationWorkspaceController extends Controller
{
    public function __construct(
        private readonly ConsultationWorkspaceService $workspaceService,
    ) {}

    /**
     * 4.3.28 会诊统一工作区。
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $result = $this->workspaceService->workspace($id, $request->user());

        return Result::success($result['msg'], $result['data']);
    }
}
