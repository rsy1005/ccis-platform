<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\ConsultationDoctorListRequest;
use App\Services\Consultation\ConsultationDoctorListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 可呼医生名录接口（接口文档 01 §4.3.19）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationDoctorQueryController extends Controller
{
    public function __construct(
        private readonly ConsultationDoctorListService $listService,
    ) {}

    /**
     * 4.3.19 可呼医生名录。
     */
    public function index(ConsultationDoctorListRequest $request): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success('获取成功', $this->listService->paginate(
            $request->filters(),
            $pagination['pageNum'],
            $pagination['pageSize']
        ));
    }
}
