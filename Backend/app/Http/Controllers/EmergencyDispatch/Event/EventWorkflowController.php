<?php

namespace App\Http\Controllers\EmergencyDispatch\Event;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Event\EventStatusRequest;
use App\Services\EmergencyDispatch\Event\EventCloseService;
use App\Services\EmergencyDispatch\Event\EventDispatchService;
use App\Services\EmergencyDispatch\Event\EventStatusService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 急救事件流转接口：状态推进、关闭、一键出警。
 */
class EventWorkflowController extends Controller
{
    public function __construct(
        private readonly EventStatusService $statusService,
        private readonly EventCloseService $closeService,
        private readonly EventDispatchService $dispatchService,
    ) {}

    public function status(
        EventStatusRequest $request,
        string $id
    ): JsonResponse {
        $data = $this->statusService->advance(
            $id,
            $request->action(),
            $request->version()
        );

        return Result::success(
            '状态推进成功',
            $data
        );
    }

    public function close(
        string $id
    ): JsonResponse {
        $data = $this->closeService->close(
            $id
        );

        return Result::success(
            '关闭成功',
            $data
        );
    }

    public function dispatch(
        string $id
    ): JsonResponse {
        $data = $this->dispatchService->dispatch(
            $id
        );

        return Result::success(
            '出警处理成功',
            $data
        );
    }
}
