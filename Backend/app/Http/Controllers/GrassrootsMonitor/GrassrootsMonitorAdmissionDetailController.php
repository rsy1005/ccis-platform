<?php

namespace App\Http\Controllers\GrassrootsMonitor;

use App\Http\Controllers\Controller;
use App\Services\GrassrootsMonitor\GrassrootsMonitorAdmissionDetailService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 住院监护详情-查询接口（接口文档 02 §4.6.3）。
 */
class GrassrootsMonitorAdmissionDetailController extends Controller
{
    public function __construct(
        private readonly GrassrootsMonitorAdmissionDetailService $detailService,
    ) {}

    /** 获取住院监护详情（4.6.3）。 */
    public function show(string $admissionId): JsonResponse
    {
        $data = $this->detailService->detail($admissionId);

        return Result::success('获取成功', $data);
    }
}
