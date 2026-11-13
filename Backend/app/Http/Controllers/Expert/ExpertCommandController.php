<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\CreateExpertRequest;
use App\Http\Requests\Expert\UpdateExpertRequest;
use App\Services\Expert\CreateExpertService;
use App\Services\Expert\DeleteExpertService;
use App\Services\Expert\UpdateExpertService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class ExpertCommandController extends Controller
{
    public function __construct(
        private readonly CreateExpertService $createService,
        private readonly UpdateExpertService $updateService,
        private readonly DeleteExpertService $deleteService,
    ) {}

    /**
     * 新增专家（同步开通账号）。
     */
    public function store(CreateExpertRequest $request): JsonResponse
    {
        return Result::success('创建成功', $this->createService->create($request->validated()));
    }

    /**
     * 编辑专家。
     */
    public function update(UpdateExpertRequest $request, string $id): JsonResponse
    {
        return Result::success('更新成功', $this->updateService->update($id, $request->validated()));
    }

    /**
     * 删除专家（同步删除账号）。
     */
    public function destroy(string $id): JsonResponse
    {
        $this->deleteService->delete($id);

        return Result::success('删除成功', null);
    }
}
