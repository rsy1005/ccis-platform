<?php

namespace App\Http\Controllers\GrassrootsMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrassrootsMonitor\GrassrootsMonitorAdmissionVitalsTimelineRequest;
use App\Services\GrassrootsMonitor\GrassrootsMonitorVitalsTimelineService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 体征时序-查询接口（接口文档 02 §4.6.5，服务端降采样）。
 */
class GrassrootsMonitorAdmissionVitalsController extends Controller
{
    public function __construct(
        private readonly GrassrootsMonitorVitalsTimelineService $timelineService,
    ) {}

    /** 获取体征时序（4.6.5）。 */
    public function index(string $admissionId, GrassrootsMonitorAdmissionVitalsTimelineRequest $request): JsonResponse
    {
        $data = $this->timelineService->timeline($admissionId, $request);

        return Result::success('获取成功', $data);
    }
}
