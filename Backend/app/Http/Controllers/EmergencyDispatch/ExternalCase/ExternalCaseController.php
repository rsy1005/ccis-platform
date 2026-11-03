<?php

namespace App\Http\Controllers\EmergencyDispatch\ExternalCase;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\ExternalCase\ExternalCaseRequest;
use App\Services\EmergencyDispatch\ExternalCase\ExternalCaseQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 120 推送病例查询（GET /api/v1/dispatch/external-cases）。
 */
class ExternalCaseController extends Controller
{
    public function __construct(
        private readonly ExternalCaseQueryService $queryService
    ) {}

    public function show(
        ExternalCaseRequest $request
    ): JsonResponse {
        $data = $this->queryService->show(
            $request->validated('extTaskNo'),
            $request->validated('patientId')
        );

        return Result::success(
            '查询成功',
            $data
        );
    }
}
