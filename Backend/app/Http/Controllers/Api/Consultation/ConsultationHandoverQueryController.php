<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Services\Consultation\ConsultationHandoverListService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 远程会诊转交记录查询接口（接口文档 01 §4.3.24）。
 *
 * 只做「收参 → 调 Service → 返回」，不碰数据库、不写业务分支。
 */
class ConsultationHandoverQueryController extends Controller
{
    public function __construct(
        private readonly ConsultationHandoverListService $listService,
    ) {}

    /**
     * 4.3.24 转交记录查询。
     */
    public function index(int $id): JsonResponse
    {
        return Result::success('获取成功', $this->listService->list($id));
    }
}
