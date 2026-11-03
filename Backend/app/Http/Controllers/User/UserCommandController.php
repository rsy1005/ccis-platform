<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\CreateUserRequest;
use App\Services\User\CreateUserService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class UserCommandController extends Controller
{
    public function __construct(private readonly CreateUserService $createService) {}

    /**
     * 创建医务人员账号。
     */
    public function store(
        CreateUserRequest $request
    ): JsonResponse {
        $data = $this->createService->create(
            $request->validated()
        );

        return Result::success(
            '创建成功',
            $data
        );
    }
}
