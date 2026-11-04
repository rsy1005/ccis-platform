<?php

namespace App\Http\Controllers\Api\DutyQueue;

use App\Http\Controllers\Controller;
use App\Http\Requests\DutyQueue\DutyQueueListRequest;
use App\Services\DutyQueue\DutyQueueListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 值班队列查询接口（接口文档 01 §4.3.26）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class DutyQueueController extends Controller
{
    public function __construct(
        private readonly DutyQueueListService $listService,
    ) {}

    /**
     * 4.3.26 值班队列查询。
     */
    public function index(DutyQueueListRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->listService->list(
            $request->filters(),
            $request->user()
        ));
    }
}
