<?php

namespace App\Http\Controllers\EmergencyDispatch\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Patient\CreatePatientRequest;
use App\Http\Requests\EmergencyDispatch\Patient\TempNoRequest;
use App\Http\Requests\EmergencyDispatch\Patient\UpdatePatientRequest;
use App\Services\EmergencyDispatch\Patient\PatientRegisterService;
use App\Services\EmergencyDispatch\Patient\PatientUpdateService;
use App\Services\EmergencyDispatch\Patient\TempNoService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 患者写接口（接口文档 01 §4.4）。
 *
 * 15 调度患者登记（已有）/ 46 患者信息修改 / 59 临时编号预取。
 */
class PatientCommandController extends Controller
{
    public function __construct(
        private readonly PatientRegisterService $registerService,
        private readonly PatientUpdateService $updateService,
        private readonly TempNoService $tempNoService
    ) {}

    /**
     * 调度患者登记（POST /api/v1/patients）
     */
    public function store(CreatePatientRequest $request): JsonResponse
    {
        $data = $this->registerService->register(
            $request->data()
        );

        return Result::success(
            '登记成功',
            $data
        );
    }

    /**
     * 4.4.3 患者信息修改
     */
    public function update(UpdatePatientRequest $request): JsonResponse
    {
        return Result::success('修改成功', $this->updateService->update($request->validated()));
    }

    /**
     * 4.4.16 临时编号预取
     */
    public function tempNo(TempNoRequest $request): JsonResponse
    {
        return Result::success(
            '预取成功',
            $this->tempNoService->reserve($request->input('clientRequestId'))
        );
    }
}
