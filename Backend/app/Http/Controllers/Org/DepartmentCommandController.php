<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Http\Requests\Org\CreateDepartmentRequest;
use App\Http\Requests\Org\UpdateDepartmentRequest;
use App\Services\Org\CreateDepartmentService;
use App\Services\Org\UpdateDepartmentService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class DepartmentCommandController extends Controller
{
    public function __construct(
        private readonly CreateDepartmentService $createService,
        private readonly UpdateDepartmentService $updateService
    ) {}

    /**
     * 新增科室。
     */
    public function store(
        CreateDepartmentRequest $request,
        string $orgId
    ): JsonResponse {
        $data = $this->createService->create(
            $orgId,
            $request->validated()
        );

        return Result::success(
            '创建成功',
            $data
        );
    }

    /**
     * 修改科室。
     */
    public function update(
        UpdateDepartmentRequest $request,
        string $id
    ): JsonResponse {
        $data = $this->updateService->update(
            $id,
            $request->validated()
        );

        return Result::success(
            '更新成功',
            $data
        );
    }
}
