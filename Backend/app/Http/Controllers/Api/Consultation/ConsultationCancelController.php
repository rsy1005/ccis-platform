<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Services\Consultation\ConsultationCancelService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 远程会诊取消接口（接口文档 01 §4.3.8）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationCancelController extends Controller
{
    public function __construct(
        private readonly ConsultationCancelService $cancelService,
    ) {}

    /**
     * 4.3.8 取消会诊。
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $result = $this->cancelService->cancel($id, $request->user());

        return Result::success($result['msg'], $result['data']);
    }
}
