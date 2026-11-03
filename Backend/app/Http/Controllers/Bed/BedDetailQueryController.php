<?php

namespace App\Http\Controllers\Bed;

use App\Http\Controllers\Controller;
use App\Services\Bed\BedDetailQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 床位监护详情-查询接口（接口文档 4.3.5，/critical、/beds、基层监护共用）。
 */
class BedDetailQueryController extends Controller
{
    public function __construct(
        private readonly BedDetailQueryService $bedDetails,
    ) {}

    /** 获取床位监护详情（4.3.5）。 */
    public function detail(string $id): JsonResponse
    {
        $data = $this->bedDetails->detail($id);

        return Result::success('获取成功', $data);
    }
}
