<?php

namespace App\Http\Controllers\EmergencyDispatch\Event;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Event\CreateEventRequest;
use App\Http\Requests\EmergencyDispatch\Event\CreateManualEventRequest;
use App\Http\Requests\EmergencyDispatch\Event\UpdateEventRequest;
use App\Services\EmergencyDispatch\Event\EventCreateService;
use App\Services\EmergencyDispatch\Event\EventDeleteService;
use App\Services\EmergencyDispatch\Event\EventUpdateService;
use App\Services\EmergencyDispatch\Event\ManualEventCreateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 急救事件写接口：接警建档、手动新增事件、信息修改、作废。
 */
class EventCommandController extends Controller
{
    public function __construct(
        private readonly EventCreateService $createService,
        private readonly ManualEventCreateService $manualCreateService,
        private readonly EventUpdateService $updateService,
        private readonly EventDeleteService $deleteService,
    ) {}

    public function store(
        CreateEventRequest $request
    ): JsonResponse {
        $data = $this->createService->create(
            $request->data()
        );

        return Result::success(
            '建档成功',
            $data
        );
    }

    /**
     * 手动新增急救事件（只报事件不派车）。
     */
    public function storeManual(
        CreateManualEventRequest $request
    ): JsonResponse {
        $data = $this->manualCreateService->create(
            $request->validated()
        );

        return Result::success(
            '创建成功',
            $data
        );
    }

    public function update(
        UpdateEventRequest $request,
        string $id
    ): JsonResponse {
        $data = $this->updateService->update(
            $id,
            $request->validated()
        );

        return Result::success(
            '修改成功',
            $data
        );
    }

    public function destroy(
        string $id
    ): JsonResponse {
        $data = $this->deleteService->delete(
            $id
        );

        return Result::success(
            '作废成功',
            $data
        );
    }
}
