<?php

namespace App\Http\Controllers\EmergencyDispatch\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Patient\ClinicalRecordListRequest;
use App\Http\Requests\EmergencyDispatch\Patient\IdentityCandidateRequest;
use App\Http\Requests\EmergencyDispatch\Patient\MedicationRecordListRequest;
use App\Http\Requests\EmergencyDispatch\Patient\NewsHistoryRequest;
use App\Http\Requests\EmergencyDispatch\Patient\NursingRecordListRequest;
use App\Http\Requests\EmergencyDispatch\Patient\PatientIdRequest;
use App\Http\Requests\EmergencyDispatch\Patient\PatientListRequest;
use App\Http\Requests\EmergencyDispatch\Patient\PatientSummaryRequest;
use App\Http\Requests\EmergencyDispatch\Patient\PatientVitalsRequest;
use App\Services\EmergencyDispatch\Patient\ClinicalRecordQueryService;
use App\Services\EmergencyDispatch\Patient\IdentityCandidateService;
use App\Services\EmergencyDispatch\Patient\IdentityLinkService;
use App\Services\EmergencyDispatch\Patient\MedicationRecordQueryService;
use App\Services\EmergencyDispatch\Patient\NewsQueryService;
use App\Services\EmergencyDispatch\Patient\NursingRecordQueryService;
use App\Services\EmergencyDispatch\Patient\PatientListQueryService;
use App\Services\EmergencyDispatch\Patient\PatientSummaryService;
use App\Services\EmergencyDispatch\Patient\PatientVitalsQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 患者登记查询接口（接口文档 01 §4.4）。
 *
 * 44 患者列表 / 51 体征时序 / 54、55 NEWS / 56 病历子记录 /
 * 57 用药 / 58 护理 / 60 统一摘要 / 61 候选 / 63 关联记录。
 */
class PatientQueryController extends Controller
{
    public function __construct(
        private readonly PatientListQueryService $listService,
        private readonly PatientVitalsQueryService $vitalsService,
        private readonly NewsQueryService $newsService,
        private readonly ClinicalRecordQueryService $clinicalRecordService,
        private readonly MedicationRecordQueryService $medicationService,
        private readonly NursingRecordQueryService $nursingService,
        private readonly PatientSummaryService $summaryService,
        private readonly IdentityCandidateService $candidateService,
        private readonly IdentityLinkService $identityLinkService
    ) {}

    /**
     * 4.4.1 患者列表查询
     */
    public function index(PatientListRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->listService->list($request));
    }

    /**
     * 4.4.8 体征时序查询
     */
    public function vitals(PatientVitalsRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->vitalsService->list($request));
    }

    /**
     * 4.4.11 获取最新 NEWS 评分
     */
    public function newsLatest(PatientIdRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->newsService->latest($request->route('patientId')));
    }

    /**
     * 4.4.12 NEWS 评分历史查询
     */
    public function newsHistory(NewsHistoryRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->newsService->history($request));
    }

    /**
     * 4.4.13 病历子记录查询
     */
    public function clinicalRecords(ClinicalRecordListRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->clinicalRecordService->list($request));
    }

    /**
     * 4.4.14 用药记录列表
     */
    public function medicationRecords(MedicationRecordListRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->medicationService->list($request));
    }

    /**
     * 4.4.15 护理记录列表
     */
    public function nursingRecords(NursingRecordListRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->nursingService->list($request));
    }

    /**
     * 4.4.17 患者统一情况摘要
     */
    public function summary(PatientSummaryRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->summaryService->summary($request));
    }

    /**
     * 4.4.18 正式档案候选查询
     */
    public function identityCandidates(IdentityCandidateRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->candidateService->candidates(
            $request->route('patientId'),
            $request->validated()
        ));
    }

    /**
     * 4.4.20 关联记录查询
     */
    public function identityLinks(PatientIdRequest $request): JsonResponse
    {
        return Result::success('查询成功', $this->identityLinkService->records($request->route('patientId')));
    }
}
