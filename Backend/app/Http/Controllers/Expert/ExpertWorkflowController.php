<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\ExpertAccountStatusRequest;
use App\Http\Requests\Expert\ExpertPasswordRequest;
use App\Http\Requests\Expert\ExpertStatusRequest;
use App\Services\Expert\ExpertAccountStatusService;
use App\Services\Expert\ExpertPasswordService;
use App\Services\Expert\ExpertStatusService;
use App\Services\Expert\ExpertWorkStatusService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class ExpertWorkflowController extends Controller
{
    public function __construct(
        private readonly ExpertStatusService $statusService,
        private readonly ExpertWorkStatusService $workStatusService,
        private readonly ExpertPasswordService $passwordService,
        private readonly ExpertAccountStatusService $accountStatusService,
    ) {}

    /**
     * 停用 / 恢复专家。
     */
    public function status(ExpertStatusRequest $request, string $id): JsonResponse
    {
        return Result::success(
            '操作成功',
            $this->statusService->update($id, (int) $request->validated()['status'])
        );
    }

    /**
     * 切换工作状态。
     */
    public function workStatus(string $id): JsonResponse
    {
        return Result::success('操作成功', $this->workStatusService->toggle($id));
    }

    /**
     * 重置登录密码。
     */
    public function password(ExpertPasswordRequest $request, string $id): JsonResponse
    {
        $this->passwordService->reset($id, (string) $request->validated()['password']);

        return Result::success('密码已重置', null);
    }

    /**
     * 启用 / 禁用登录账号。
     */
    public function accountStatus(ExpertAccountStatusRequest $request, string $id): JsonResponse
    {
        return Result::success(
            '操作成功',
            $this->accountStatusService->update($id, (bool) $request->validated()['enabled'])
        );
    }
}
