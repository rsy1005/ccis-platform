<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationAcceptRequest;
use App\Http\Requests\Consultation\ConsultationStartRequest;
use App\Services\Consultation\ConsultationAcceptService;
use App\Services\Consultation\ConsultationStartService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊流转接口（接口文档 01 §4.3）：接单与开始。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationWorkflowController extends Controller
{
    public function __construct(
        private readonly ConsultationAcceptService $acceptService,
        private readonly ConsultationStartService $startService,
    ) {}

    /**
     * 4.3.5 会诊接单/分派。
     */
    public function accept(ConsultationAcceptRequest $request, int $id): JsonResponse
    {
        $result = $this->acceptService->accept(
            $id,
            $request->doctorId(),
            $request->version(),
            $request->user()
        );

        return Result::success($result['msg'], $result['data']);
    }

    /**
     * 4.3.6 开始会诊。
     */
    public function start(ConsultationStartRequest $request, int $id): JsonResponse
    {
        $data = $this->startService->start(
            $id,
            $request->version(),
            $request->user()
        );

        return Result::success('已开始会诊', $data);
    }
}
