<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Services\Consultation\VehicleConsultationStatusService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 车辆会诊状态查询接口（接口文档 01 §4.3.20）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class VehicleConsultationStatusController extends Controller
{
    public function __construct(
        private readonly VehicleConsultationStatusService $statusService,
    ) {}

    /**
     * 4.3.20 车辆会诊状态查询。
     */
    public function show(int $vehicleId): JsonResponse
    {
        return Result::success('获取成功', $this->statusService->show($vehicleId));
    }
}
