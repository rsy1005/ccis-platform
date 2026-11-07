<?php

namespace App\Http\Controllers\Api\DutyQueue;

use App\Http\Controllers\Controller;
use App\Http\Requests\DutyQueue\DutyQueueCreateRequest;
use App\Http\Requests\DutyQueue\DutyQueueStatusRequest;
use App\Http\Requests\DutyQueue\DutyQueueUpdateRequest;
use App\Services\DutyQueue\DutyQueueCreateService;
use App\Services\DutyQueue\DutyQueueStatusService;
use App\Services\DutyQueue\DutyQueueUpdateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 值班队列维护接口（接口文档 01 §4.3.27）。
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class DutyQueueCommandController extends Controller
{
    public function __construct(
        private readonly DutyQueueCreateService $createService,
        private readonly DutyQueueUpdateService $updateService,
        private readonly DutyQueueStatusService $statusService,
    ) {}

    public function store(DutyQueueCreateRequest $request): JsonResponse
    {
        return Result::success('创建成功', $this->createService->create(
            $request->payload(),
            $request->user()
        ));
    }

    public function update(DutyQueueUpdateRequest $request, int $id): JsonResponse
    {
        return Result::success('保存成功', $this->updateService->update(
            $id,
            $request->payload(),
            $request->user()
        ));
    }

    public function status(DutyQueueStatusRequest $request, int $id): JsonResponse
    {
        $result = $this->statusService->update($id, $request->enabled(), $request->user());

        return Result::success($result['msg'], $result['data']);
    }
}
