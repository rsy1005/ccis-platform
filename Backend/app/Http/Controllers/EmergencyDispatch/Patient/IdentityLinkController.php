<?php

namespace App\Http\Controllers\EmergencyDispatch\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Patient\IdentityLinkCorrectRequest;
use App\Http\Requests\EmergencyDispatch\Patient\IdentityLinkRequest;
use App\Services\EmergencyDispatch\Patient\IdentityLinkService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 身份关联写接口（接口文档 01 §4.4.19/4.4.21）。
 *
 * 62 确认身份关联 / 64 更正关联。
 */
class IdentityLinkController extends Controller
{
    public function __construct(
        private readonly IdentityLinkService $identityLinkService
    ) {}

    /**
     * 4.4.19 确认身份关联
     */
    public function store(IdentityLinkRequest $request): JsonResponse
    {
        return Result::success('关联成功', $this->identityLinkService->link($request->validated()));
    }

    /**
     * 4.4.21 更正关联
     */
    public function correct(IdentityLinkCorrectRequest $request): JsonResponse
    {
        return Result::success('更正成功', $this->identityLinkService->correct($request->validated()));
    }
}
