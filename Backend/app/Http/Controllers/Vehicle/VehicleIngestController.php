<?php

namespace App\Http\Controllers\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicle\DeviceStatusReportRequest;
use App\Http\Requests\Vehicle\VehicleTrackReportRequest;
use App\Services\Vehicle\DeviceStatusIngestService;
use App\Services\Vehicle\VehicleTrackIngestService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 车辆监控内部写入接口（接口文档 01 §4.5.5 / 4.5.7，服务间鉴权）。
 */
class VehicleIngestController extends Controller
{
    public function __construct(
        private readonly VehicleTrackIngestService $trackIngest,
        private readonly DeviceStatusIngestService $deviceIngest,
    ) {}

    public function reportTrack(VehicleTrackReportRequest $request): JsonResponse
    {
        return Result::success('上报成功', $this->trackIngest->report(
            $request->validated('id'),
            $request->validated('points'),
        ));
    }

    public function reportDeviceStatus(DeviceStatusReportRequest $request): JsonResponse
    {
        return Result::success('上报成功', $this->deviceIngest->report(
            $request->validated('id'),
            $request->validatedSnake(),
        ));
    }
}
