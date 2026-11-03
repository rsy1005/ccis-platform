<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\CreateUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\UserStatusRequest;
use App\Http\Requests\User\ResetPasswordRequest;
use App\Http\Requests\User\UserListRequest;
use App\Services\User\CreateUserService;
use App\Services\User\DeleteUserService;
use App\Services\User\ResetPasswordService;
use App\Services\User\UpdateUserService;
use App\Services\User\UserDetailService;
use App\Services\User\UserListService;
use App\Services\User\UserStatusService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class UserQueryController extends Controller
{
    public function __construct(private readonly UserListService $listService, private readonly UserDetailService $detailService) {}

    /**
     * 医务人员列表。
     */
    public function index(
        UserListRequest $request
    ): JsonResponse {
        $data = $this->listService->list(
            $request->filters(),
            (int) $request->input('pageNum', 1),
            (int) $request->input('pageSize', 20)
        );

        return Result::success(
            '查询成功',
            $data
        );
    }

    /**
     * 人员详情。
     */
    public function show(
        string $userId
    ): JsonResponse {
        $data = $this->detailService->show(
            $userId
        );

        return Result::success(
            '查询成功',
            $data
        );
    }
}
