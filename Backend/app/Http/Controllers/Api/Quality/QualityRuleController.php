<?php

namespace App\Http\Controllers\Api\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quality\QualityRuleListRequest;
use App\Http\Requests\Quality\QualityRuleSaveRequest;
use App\Services\Quality\RuleEngineService;
use App\Services\Quality\RuleRunService;
use App\Services\Quality\RuleService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 医疗质控 · 质控规则接口（接口文档 06 §4.3）。
 */
class QualityRuleController extends Controller
{
    public function __construct(
        private readonly RuleService $ruleService,
        private readonly RuleRunService $runService,
        private readonly RuleEngineService $engineService,
    ) {}

    /**
     * 4.3.1 规则列表。
     */
    public function index(QualityRuleListRequest $request): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success('获取成功', $this->ruleService->paginate(
            $request->filters(),
            $pagination['pageNum'],
            $pagination['pageSize']
        ));
    }

    /**
     * 4.3.0 指标目录（条件构造器数据源；静态路径先于 {id} 注册）。
     */
    public function metrics(): JsonResponse
    {
        return Result::success('获取成功', $this->ruleService->metricCatalog());
    }

    /**
     * 4.3.2 新增规则。
     */
    public function store(QualityRuleSaveRequest $request): JsonResponse
    {
        return Result::success('创建成功', $this->ruleService->create(
            $request->payload(),
            $request->user()
        ), 201);
    }

    /**
     * 4.3.3 编辑规则。
     */
    public function update(QualityRuleSaveRequest $request, int $id): JsonResponse
    {
        return Result::success('更新成功', $this->ruleService->update($id, $request->payload()));
    }

    /**
     * 4.3.4 启停规则。
     */
    public function toggleEnabled(Request $request, int $id): JsonResponse
    {
        return Result::success('启停成功', $this->ruleService->toggleEnabled(
            $id,
            (int) $request->input('enabled')
        ));
    }

    /**
     * 4.3.5 规则试跑（只统计不落问题）。
     */
    public function dryRun(Request $request, int $id): JsonResponse
    {
        return Result::success('试跑完成', $this->engineService->dryRun($id, $request->user()));
    }

    /**
     * 4.3.6 规则执行（命中自动登记质控问题）。
     */
    public function execute(Request $request, int $id): JsonResponse
    {
        return Result::success('执行完成', $this->engineService->execute($id, $request->user()));
    }

    /**
     * 4.3.7 执行记录列表。
     */
    public function runs(Request $request, int $id): JsonResponse
    {
        $pageNum = max(1, (int) $request->input('pageNum', 1));
        $pageSize = min(100, max(1, (int) $request->input('pageSize', 10)));

        return Result::success('获取成功', $this->runService->paginate($id, $pageNum, $pageSize));
    }
}
