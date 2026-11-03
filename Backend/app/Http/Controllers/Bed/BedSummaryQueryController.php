<?php

namespace App\Http\Controllers\Bed;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bed\BedDepartmentQueryRequest;
use App\Http\Requests\Bed\BedHospitalQueryRequest;
use App\Services\Bed\BedSummaryQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 床位汇总-查询接口（接口文档 3.4：医院汇总 4.3.2 / 科室汇总 4.3.3）。
 */
class BedSummaryQueryController extends Controller
{
    public function __construct(
        private readonly BedSummaryQueryService $summaries,
    ) {}

    /** 获取医院床位汇总（4.3.2，不分页）。 */
    public function hospitals(BedHospitalQueryRequest $request): JsonResponse
    {
        $data = $this->summaries->hospitals($request->validated());

        return Result::success('获取成功', $data);
    }

    /** 获取科室床位汇总（4.3.3，分页）。 */
    public function departments(BedDepartmentQueryRequest $request): JsonResponse
    {
        $data = $this->summaries->departments(array_merge($request->validated(), $request->paginationData()));

        return Result::success('获取成功', $data);
    }
}
