<?php

namespace App\Http\Controllers\EmergencyDispatch\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Patient\Push120RegistrationRequest;
use App\Http\Requests\EmergencyDispatch\Patient\SceneRegistrationRequest;
use App\Services\EmergencyDispatch\Patient\Push120RegistrationService;
use App\Services\EmergencyDispatch\Patient\SceneRegistrationService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 登记单写接口（接口文档 01 §4.4.2/4.4.5）。
 *
 * 45 现场登记建档 / 48 120 患者推送登记。
 */
class RegistrationCommandController extends Controller
{
    public function __construct(
        private readonly SceneRegistrationService $sceneService,
        private readonly Push120RegistrationService $push120Service
    ) {}

    /**
     * 4.4.2 现场登记建档
     */
    public function store(SceneRegistrationRequest $request): JsonResponse
    {
        return Result::success('登记成功', $this->sceneService->register($request->validated()));
    }

    /**
     * 4.4.5 120 患者推送登记
     */
    public function push120(Push120RegistrationRequest $request): JsonResponse
    {
        return Result::success('登记成功', $this->push120Service->register($request->validated()));
    }
}
