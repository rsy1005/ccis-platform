<?php

namespace App\Http\Controllers\FiveCenters;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiveCenters\FiveCentersPatientListRequest;
use App\Services\FiveCenters\FiveCentersPatientListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 五大中心-在管患者列表查询（接口文档 02 §4.5.2）。
 */
class FiveCentersPatientListController extends Controller
{
    public function __construct(
        private readonly FiveCentersPatientListService $patientListService,
    ) {}

    /**
     * 获取中心患者列表。
     */
    public function list(FiveCentersPatientListRequest $request): JsonResponse
    {
        $data = $this->patientListService->list(
            array_merge($request->validated(), $request->paginationData())
        );

        return Result::success('获取成功', $data);
    }
}