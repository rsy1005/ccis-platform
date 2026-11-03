<?php

namespace App\Http\Controllers\EmergencyDispatch\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Patient\CreatePatientRequest;
use App\Services\EmergencyDispatch\Patient\PatientRegisterService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 调度患者登记（POST /api/v1/patients）。
 */
class PatientCommandController extends Controller
{
    public function __construct(
        private readonly PatientRegisterService $registerService
    ) {}

    public function store(
        CreatePatientRequest $request
    ): JsonResponse {
        $data = $this->registerService->register(
            $request->data()
        );

        return Result::success(
            '登记成功',
            $data
        );
    }
}
