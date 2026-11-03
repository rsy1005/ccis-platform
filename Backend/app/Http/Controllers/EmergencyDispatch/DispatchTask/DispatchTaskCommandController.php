<?php

namespace App\Http\Controllers\EmergencyDispatch\DispatchTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\DispatchTask\CreateDispatchTaskRequest;
use App\Services\EmergencyDispatch\DispatchTask\DispatchTaskCreateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 调度任务写接口：手工兜底创建。
 */
class DispatchTaskCommandController extends Controller
{
    public function __construct(
        private readonly DispatchTaskCreateService $createService
    ) {}

    public function store(
        CreateDispatchTaskRequest $request
    ): JsonResponse {
        $data = $this->createService->create(
            $request->validated()
        );

        return Result::success(
            '创建成功',
            $data
        );
    }
}
