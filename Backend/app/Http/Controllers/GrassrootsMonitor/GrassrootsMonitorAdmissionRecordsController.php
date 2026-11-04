<?php

namespace App\Http\Controllers\GrassrootsMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrassrootsMonitor\GrassrootsMonitorAdmissionRecordsRequest;
use App\Services\GrassrootsMonitor\GrassrootsMonitorAdmissionRecordService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 分类记录-查询接口（接口文档 02 §4.6.4，页签懒加载）。
 */
class GrassrootsMonitorAdmissionRecordsController extends Controller
{
    public function __construct(
        private readonly GrassrootsMonitorAdmissionRecordService $recordService,
    ) {}

    /** 获取分类记录（4.6.4）。 */
    public function index(string $admissionId, GrassrootsMonitorAdmissionRecordsRequest $request): JsonResponse
    {
        $data = $this->recordService->list($admissionId, $request);

        return Result::success('获取成功', $data);
    }
}
