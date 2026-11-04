<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationStatsRequest;
use App\Services\Consultation\ConsultationStatsService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 会诊队列统计接口（接口文档 01 §4.3.18）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationStatsController extends Controller
{
    public function __construct(
        private readonly ConsultationStatsService $statsService,
    ) {}

    /**
     * 4.3.18 会诊队列统计。
     */
    public function show(ConsultationStatsRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->statsService->stats(
            $request->scope(),
            $request->user()
        ));
    }
}
