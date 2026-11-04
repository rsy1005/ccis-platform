<?php

namespace App\Http\Controllers\GrassrootsMonitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrassrootsMonitor\GrassrootsMonitorVitalsRequest;
use App\Services\GrassrootsMonitor\GrassrootsMonitorVitalsService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 体征一览-查询接口（接口文档 02 §4.6.2，/critical 与 /beds 右侧共用）。
 */
class GrassrootsMonitorVitalsController extends Controller
{
    public function __construct(
        private readonly GrassrootsMonitorVitalsService $vitalsService,
    ) {}

    /** 获取体征一览（4.6.2）。 */
    public function index(GrassrootsMonitorVitalsRequest $request): JsonResponse
    {
        $data = $this->vitalsService->list($request);

        return Result::success('获取成功', $data);
    }
}
