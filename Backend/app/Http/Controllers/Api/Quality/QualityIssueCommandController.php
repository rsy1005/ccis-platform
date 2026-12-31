<?php

namespace App\Http\Controllers\Api\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quality\QualityIssueCreateRequest;
use App\Http\Requests\Quality\QualityIssueProcessRequest;
use App\Services\Quality\IssueCommandService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 医疗质控 · 质控看板命令接口（接口文档 06 §4.1）。
 */
class QualityIssueCommandController extends Controller
{
    public function __construct(
        private readonly IssueCommandService $commandService,
    ) {}

    /**
     * 4.1.2 登记质控问题。
     */
    public function store(QualityIssueCreateRequest $request): JsonResponse
    {
        return Result::success('登记成功', $this->commandService->create(
            $request->payload(),
            $request->user()
        ), 201);
    }

    /**
     * 4.1.4 整改处理（PENDING / PROCESSING → RESOLVED）。
     */
    public function process(QualityIssueProcessRequest $request, int $id): JsonResponse
    {
        return Result::success('整改处理成功', $this->commandService->process(
            $id,
            (string) $request->input('remark'),
            $request->filled('handler') ? (string) $request->input('handler') : null,
            $request->user()
        ));
    }

    /**
     * 4.1.5 关闭问题。
     */
    public function close(Request $request, int $id): JsonResponse
    {
        return Result::success('问题已关闭', $this->commandService->close($id, $request->user()));
    }

    /**
     * 4.1.5 重开问题。
     */
    public function reopen(Request $request, int $id): JsonResponse
    {
        return Result::success('问题已重开', $this->commandService->reopen($id, $request->user()));
    }
}
