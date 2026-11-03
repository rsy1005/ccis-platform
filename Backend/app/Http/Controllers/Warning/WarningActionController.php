<?php

namespace App\Http\Controllers\Warning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Warning\WarningActionRequest;
use App\Services\Warning\WarningActionService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 预警处置动作（接口文档 02 §4.1.4）。
 */
class WarningActionController extends Controller
{
    public function __construct(private readonly WarningActionService $actionService) {}

    /**
     * POST /api/v1/warnings/{id}/actions
     */
    public function store(WarningActionRequest $request): JsonResponse
    {
        return Result::success(data: $this->actionService->handle(
            (string) $request->route('id'),
            $request,
            $request->user(),
        ));
    }
}
