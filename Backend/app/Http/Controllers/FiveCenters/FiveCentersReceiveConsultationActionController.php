<?php

namespace App\Http\Controllers\FiveCenters;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiveCenters\FiveCentersAcceptRequest;
use App\Http\Requests\FiveCenters\FiveCentersCompleteRequest;
use App\Services\FiveCenters\FiveCentersReceiveConsultationActionService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 五大中心-接收会诊动作（接口文档 02 §4.5.4 / §4.5.5）。
 */
class FiveCentersReceiveConsultationActionController extends Controller
{
    public function __construct(
        private readonly FiveCentersReceiveConsultationActionService $actionService,
    ) {}

    /**
     * 接收会诊接单（PENDING → PROCESSING，version 乐观锁，重复接单幂等）。
     */
    public function accept(FiveCentersAcceptRequest $request): JsonResponse
    {
        $data = $this->actionService->accept(
            (string) $request->route('code'),
            (int) $request->route('id'),
            (int) $request->validated('version'),
        );

        return Result::success('接单成功', $data);
    }

    /**
     * 接收会诊完成处理（PROCESSING → PROCESSED，处理意见必填，重复完成幂等）。
     */
    public function complete(FiveCentersCompleteRequest $request): JsonResponse
    {
        $data = $this->actionService->complete(
            (string) $request->route('code'),
            (int) $request->route('id'),
            (string) $request->validated('note'),
            (int) $request->validated('version'),
        );

        return Result::success('已完成处理', $data);
    }
}
