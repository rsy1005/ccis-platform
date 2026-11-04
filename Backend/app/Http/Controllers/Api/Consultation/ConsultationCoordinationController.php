<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationCoordinationRequest;
use App\Services\Consultation\ConsultationCoordinationService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊请求协调接口（接口文档 01 §4.3.25）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationCoordinationController extends Controller
{
    public function __construct(
        private readonly ConsultationCoordinationService $coordinationService,
    ) {}

    /**
     * 4.3.25 请求协调。
     */
    public function store(ConsultationCoordinationRequest $request, int $id): JsonResponse
    {
        $result = $this->coordinationService->request(
            $id,
            $request->reason(),
            $request->channels(),
            $request->user()
        );

        return Result::success($result['msg'], $result['data']);
    }
}
