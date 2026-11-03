<?php

namespace App\Http\Controllers\EmergencyDispatch\Event;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Event\EventListRequest;
use App\Services\EmergencyDispatch\Event\EventDetailService;
use App\Services\EmergencyDispatch\Event\EventListService;
use App\Services\EmergencyDispatch\Event\TreatmentPlanService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 急救事件读接口：列表、详情、救治方案。
 */
class EventQueryController extends Controller
{
    public function __construct(
        private readonly EventListService $listService,
        private readonly EventDetailService $detailService,
        private readonly TreatmentPlanService $treatmentPlanService,
    ) {}

    public function index(
        EventListRequest $request
    ): JsonResponse {
        $data = $this->listService->paginate(
            $request->paginationData(),
            $request->filters()
        );

        return Result::success(
            '查询成功',
            $data
        );
    }

    public function show(
        string $id
    ): JsonResponse {
        $data = $this->detailService->detail(
            $id
        );

        return Result::success(
            '查询成功',
            $data
        );
    }

    public function treatmentPlan(
        string $id
    ): JsonResponse {
        $data = $this->treatmentPlanService->forEvent(
            $id
        );

        return Result::success(
            '查询成功',
            $data
        );
    }
}
