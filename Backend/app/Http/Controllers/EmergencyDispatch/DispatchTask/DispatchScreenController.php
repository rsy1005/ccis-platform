<?php

namespace App\Http\Controllers\EmergencyDispatch\DispatchTask;

use App\Http\Controllers\Controller;
use App\Services\EmergencyDispatch\DispatchTask\DispatchScreenService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 实时调度大屏轮询（GET /api/v1/dispatch/screen）。
 */
class DispatchScreenController extends Controller
{
    public function __construct(
        private readonly DispatchScreenService $screenService
    ) {}

    public function show(): JsonResponse
    {
        $data = $this->screenService->screen();

        return Result::success(
            '查询成功',
            $data
        );
    }
}
