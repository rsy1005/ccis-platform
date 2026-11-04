<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationHandoverHandleRequest;
use App\Services\Consultation\ConsultationHandoverAcceptService;
use App\Services\Consultation\ConsultationHandoverRejectService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊转交处理接口（接口文档 01 §4.3.22 / 4.3.23）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationHandoverHandleController extends Controller
{
    public function __construct(
        private readonly ConsultationHandoverAcceptService $acceptService,
        private readonly ConsultationHandoverRejectService $rejectService,
    ) {}

    /**
     * 4.3.22 接受转交。
     */
    public function accept(ConsultationHandoverHandleRequest $request, int $id): JsonResponse
    {
        $data = $this->acceptService->accept(
            $id,
            $request->handoverId(),
            $request->version(),
            $request->user()
        );

        return Result::success('已接受转交', $data);
    }

    /**
     * 4.3.23 拒绝承接。
     */
    public function reject(ConsultationHandoverHandleRequest $request, int $id): JsonResponse
    {
        $data = $this->rejectService->reject(
            $id,
            $request->handoverId(),
            $request->reason(),
            $request->version(),
            $request->user()
        );

        return Result::success('已拒绝承接', $data);
    }
}
