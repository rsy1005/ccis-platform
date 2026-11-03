<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetPasswordRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\UserStatusRequest;
use App\Services\User\DeleteUserService;
use App\Services\User\ResetPasswordService;
use App\Services\User\UpdateUserService;
use App\Services\User\UserStatusService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class UserWorkflowController extends Controller
{
    public function __construct(
        private readonly UpdateUserService $updateService,
        private readonly UserStatusService $statusService,
        private readonly DeleteUserService $deleteService,
        private readonly ResetPasswordService $resetService
    ) {}

    /**
     * 更新人员信息。
     */
    public function update(
        UpdateUserRequest $request,
        string $userId
    ): JsonResponse {
        $data = $this->updateService->update(
            $userId,
            $request->validated()
        );

        return Result::success(
            '更新成功',
            $data
        );
    }

    /**
     * 启用/停用账号。
     */
    public function status(
        UserStatusRequest $request,
        string $userId
    ): JsonResponse {
        $data = $this->statusService->toggle(
            $userId,
            $request->input('status')
        );

        return Result::success(
            '状态切换成功',
            $data
        );
    }

    /**
     * 删除人员（软删除）。
     */
    public function destroy(
        string $id
    ): JsonResponse {
        $data = $this->deleteService->delete(
            $id
        );

        return Result::success(
            '删除成功',
            $data
        );
    }

    /**
     * 重置密码。
     */
    public function password(
        ResetPasswordRequest $request,
        string $userId
    ): JsonResponse {
        $data = $this->resetService->reset(
            $userId,
            $request->input('newPassword')
        );

        return Result::success(
            '密码重置成功',
            $data
        );
    }
}
