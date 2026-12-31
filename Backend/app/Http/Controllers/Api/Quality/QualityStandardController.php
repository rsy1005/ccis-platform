<?php

namespace App\Http\Controllers\Api\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quality\QualityStandardListRequest;
use App\Http\Requests\Quality\QualityStandardSaveRequest;
use App\Services\Quality\StandardService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 医疗质控 · 质控标准接口（接口文档 06 §4.2）。
 */
class QualityStandardController extends Controller
{
    public function __construct(
        private readonly StandardService $standardService,
    ) {}

    /**
     * 4.2.1 标准列表。
     */
    public function index(QualityStandardListRequest $request): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success('获取成功', $this->standardService->paginate(
            $request->filters(),
            $pagination['pageNum'],
            $pagination['pageSize']
        ));
    }

    /**
     * 4.2.2 新增标准。
     */
    public function store(QualityStandardSaveRequest $request): JsonResponse
    {
        return Result::success('创建成功', $this->standardService->create(
            $request->payload(),
            $request->user()
        ), 201);
    }

    /**
     * 4.2.3 编辑标准。
     */
    public function update(QualityStandardSaveRequest $request, int $id): JsonResponse
    {
        return Result::success('更新成功', $this->standardService->update($id, $request->payload()));
    }

    /**
     * 4.2.4 启停标准。
     */
    public function toggleEnabled(Request $request, int $id): JsonResponse
    {
        return Result::success('启停成功', $this->standardService->toggleEnabled(
            $id,
            (int) $request->input('enabled')
        ));
    }

    /**
     * 4.2.5 删除标准。
     */
    public function destroy(int $id): JsonResponse
    {
        $this->standardService->destroy($id);

        return Result::success('删除成功');
    }
}
