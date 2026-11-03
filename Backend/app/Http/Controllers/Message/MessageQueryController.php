<?php

namespace App\Http\Controllers\Message;

use App\Http\Controllers\Controller;
use App\Http\Requests\Message\MessageListRequest;
use App\Services\Message\MessageListService;
use App\Services\Message\MessageUnreadService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 消息查询（接口文档 02 §4.1.6 / §4.1.9）。
 */
class MessageQueryController extends Controller
{
    public function __construct(
        private readonly MessageListService $listService,
        private readonly MessageUnreadService $unreadService,
    ) {}

    /**
     * GET /api/v1/messages
     */
    public function index(MessageListRequest $request): JsonResponse
    {
        return Result::success(data: $this->listService->handle($request, (int) $request->user()->id));
    }

    /**
     * GET /api/v1/messages/unread-count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return Result::success(data: $this->unreadService->handle((int) $request->user()->id));
    }
}
