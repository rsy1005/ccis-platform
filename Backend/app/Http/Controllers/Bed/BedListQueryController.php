<?php

namespace App\Http\Controllers\Bed;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bed\BedListRequest;
use App\Services\Bed\BedListQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 床位列表-查询接口（接口文档 4.3.4）。
 */
class BedListQueryController extends Controller
{
    public function __construct(
        private readonly BedListQueryService $beds,
    ) {}

    /** 获取床位列表（4.3.4，分页）。 */
    public function list(BedListRequest $request): JsonResponse
    {
        $data = $this->beds->list(array_merge($request->validated(), $request->paginationData()));

        return Result::success('获取成功', $data);
    }
}
