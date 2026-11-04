<?php

namespace App\Http\Controllers\EmergencyDispatch\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Patient\NewsEvaluateRequest;
use App\Http\Requests\EmergencyDispatch\Patient\VitalBatchReportRequest;
use App\Services\EmergencyDispatch\Patient\NewsEvaluateService;
use App\Services\EmergencyDispatch\Patient\VitalBatchIngestService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 患者登记内部接口（/internal/v1，接口文档 01 §4.4.9/4.4.10）。
 *
 * 52 体征批量写入 / 53 NEWS 评分计算。
 */
class PatientIngestController extends Controller
{
    public function __construct(
        private readonly VitalBatchIngestService $vitalBatchService,
        private readonly NewsEvaluateService $newsEvaluateService
    ) {}

    /**
     * 4.4.9 体征批量写入
     */
    public function vitalsBatch(VitalBatchReportRequest $request): JsonResponse
    {
        return Result::success('写入成功', $this->vitalBatchService->batch($request->input('items')));
    }

    /**
     * 4.4.10 NEWS 评分计算
     */
    public function newsEvaluate(NewsEvaluateRequest $request): JsonResponse
    {
        return Result::success('计算成功', $this->newsEvaluateService->evaluate($request->validated()));
    }
}
