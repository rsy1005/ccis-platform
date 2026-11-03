<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationParticipantCreateRequest;
use App\Services\Consultation\ConsultationParticipantCreateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊参与人写入接口（接口文档 01 §4.3.11）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationParticipantCommandController extends Controller
{
    public function __construct(
        private readonly ConsultationParticipantCreateService $createService,
    ) {}

    /**
     * 4.3.11 追加会诊参与人。
     */
    public function store(ConsultationParticipantCreateRequest $request, int $id): JsonResponse
    {
        $data = $this->createService->create(
            $id,
            $request->userId(),
            $request->name(),
            $request->phone(),
            $request->user()
        );

        return Result::success('追加成功', $data);
    }
}
