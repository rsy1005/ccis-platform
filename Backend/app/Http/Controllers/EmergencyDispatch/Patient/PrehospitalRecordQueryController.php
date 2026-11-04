<?php

namespace App\Http\Controllers\EmergencyDispatch\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Patient\PrehospitalRecordIdRequest;
use App\Http\Requests\EmergencyDispatch\Patient\PrehospitalRecordListRequest;
use App\Services\EmergencyDispatch\Patient\PrehospitalRecordQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 院前病历查询（接口文档 01 §4.4.6/4.4.7）。
 *
 * 49 列表 / 50 详情。
 */
class PrehospitalRecordQueryController extends Controller
{
    public function __construct(
        private readonly PrehospitalRecordQueryService $service
    ) {}

    /**
     * 4.4.6 院前病历列表查询
     */
    public function index(PrehospitalRecordListRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->service->list($request));
    }

    /**
     * 4.4.7 院前病历详情查询
     */
    public function show(PrehospitalRecordIdRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->service->show($request));
    }
}
