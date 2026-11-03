<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationFinishRequest;
use App\Services\Consultation\ConsultationFinishService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊结束接口（接口文档 01 §4.3）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationFinishController extends Controller
{
    public function __construct(
        private readonly ConsultationFinishService $finishService,
    ) {}

    /**
     * 4.3.7 结束会诊。
     */
    public function finish(ConsultationFinishRequest $request, int $id): JsonResponse
    {
        $result = $this->finishService->finish(
            $id,
            $request->conclusion(),
            $request->version(),
            $request->user()
        );

        return Result::success($result['msg'], $result['data']);
    }
}
