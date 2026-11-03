<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationCreateRequest;
use App\Http\Requests\Consultation\ConsultationUpdateRequest;
use App\Services\Consultation\ConsultationCreateService;
use App\Services\Consultation\ConsultationUpdateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊建单与修改接口（接口文档 01 §4.3）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationCommandController extends Controller
{
    public function __construct(
        private readonly ConsultationCreateService $createService,
        private readonly ConsultationUpdateService $updateService,
    ) {}

    /**
     * 4.3.2 发起远程会诊。
     */
    public function store(ConsultationCreateRequest $request): JsonResponse
    {
        $result = $this->createService->create($request->validatedSnake(), $request->user());

        return Result::success($result['msg'], $result['data']);
    }

    /**
     * 4.3.4 修改会诊单。
     */
    public function update(ConsultationUpdateRequest $request, int $id): JsonResponse
    {
        $data = $this->updateService->update(
            $id,
            $request->updateData(),
            $request->user()
        );

        return Result::success('修改成功', $data);
    }
}
