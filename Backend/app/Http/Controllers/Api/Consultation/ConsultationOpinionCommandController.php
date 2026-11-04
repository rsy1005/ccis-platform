<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationOpinionCreateRequest;
use App\Services\Consultation\ConsultationOpinionCreateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊过程意见写入接口（接口文档 01 §4.3.13）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationOpinionCommandController extends Controller
{
    public function __construct(
        private readonly ConsultationOpinionCreateService $createService,
    ) {}

    /**
     * 4.3.13 提交过程意见。
     */
    public function store(ConsultationOpinionCreateRequest $request, int $id): JsonResponse
    {
        $data = $this->createService->create(
            $id,
            $request->content(),
            $request->voiceUrl(),
            $request->user()
        );

        return Result::success('提交成功', $data);
    }
}
