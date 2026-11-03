<?php

namespace App\Http\Controllers\Message;

use App\Http\Controllers\Controller;
use App\Http\Requests\Message\MessageReadAllRequest;
use App\Http\Requests\Message\MessageReadRequest;
use App\Services\Message\MessageReadAllService;
use App\Services\Message\MessageReadService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 消息已读（接口文档 02 §4.1.7 / §4.1.8）。
 */
class MessageReadController extends Controller
{
    public function __construct(
        private readonly MessageReadService $readService,
        private readonly MessageReadAllService $readAllService,
    ) {}

    /**
     * PUT /api/v1/messages/{id}/read
     */
    public function read(MessageReadRequest $request): JsonResponse
    {
        return Result::success(data: $this->readService->handle(
            (string) $request->route('id'),
            (int) $request->user()->id,
        ));
    }

    /**
     * PUT /api/v1/messages/read-all
     */
    public function readAll(MessageReadAllRequest $request): JsonResponse
    {
        return Result::success(data: $this->readAllService->handle(
            $request->input('category'),
            (int) $request->user()->id,
        ));
    }
}
