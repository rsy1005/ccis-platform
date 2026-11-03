<?php

namespace App\Http\Controllers\Bed;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bed\BedReservedRequest;
use App\Services\Bed\BedReservedQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 预留床位-查询接口（接口文档 4.3.7）。
 */
class BedReservedQueryController extends Controller
{
    public function __construct(
        private readonly BedReservedQueryService $reservedBeds,
    ) {}

    /** 获取预留床位列表（4.3.7，分页）。 */
    public function reserved(BedReservedRequest $request): JsonResponse
    {
        $data = $this->reservedBeds->reserved(array_merge($request->validated(), $request->paginationData()));

        return Result::success('获取成功', $data);
    }
}
