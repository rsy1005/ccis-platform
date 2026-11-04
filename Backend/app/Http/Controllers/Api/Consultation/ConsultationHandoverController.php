<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationHandoverRequest;
use App\Services\Consultation\ConsultationHandoverCreateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊转交发起接口（接口文档 01 §4.3.21）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationHandoverController extends Controller
{
    public function __construct(
        private readonly ConsultationHandoverCreateService $createService,
    ) {}

    /**
     * 4.3.21 会诊转交。
     */
    public function store(ConsultationHandoverRequest $request, int $id): JsonResponse
    {
        $data = $this->createService->create(
            $id,
            $request->targetDoctorId(),
            $request->targetQueueId(),
            $request->reason(),
            $request->version(),
            $request->user()
        );

        return Result::success('转交已发起', $data);
    }
}
