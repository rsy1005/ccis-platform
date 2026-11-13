<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationQuickCreateRequest;
use App\Services\Consultation\ConsultationQuickCreateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 救护车一键发起远程会诊接口（01B §3.2.1）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationQuickCreateController extends Controller
{
    public function __construct(
        private readonly ConsultationQuickCreateService $quickCreateService,
    ) {}

    /**
     * 3.2.1 一键发起（救护车端）。
     */
    public function store(ConsultationQuickCreateRequest $request): JsonResponse
    {
        $result = $this->quickCreateService->create($request->validatedSnake(), $request->user());

        return Result::success($result['msg'], $result['data']);
    }
}
