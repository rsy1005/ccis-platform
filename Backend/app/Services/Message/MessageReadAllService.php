<?php

namespace App\Services\Message;

use App\Models\MsgMessage;

/**
 * 消息全部已读（接口文档 02 §4.1.8）。
 *
 * 支持按分类过滤；幂等，返回最新未读数。
 */
class MessageReadAllService
{
    public function __construct(private readonly MessageUnreadService $unreadService) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(?string $category, int $userId): array
    {
        $now = now();

        MsgMessage::query()
            ->where('receiver_id', $userId)
            ->whereNull('read_at')
            ->when($category !== null && $category !== '', fn ($q) => $q->where('category', $category))
            ->update(['read_at' => $now]);

        $unread = $this->unreadService->fresh($userId);

        return [
            'unreadCount' => $unread['unreadCount'],
            'categoryUnread' => $unread['categoryUnread'],
            'updatedAt' => $now->format('Y-m-d H:i:s'),
        ];
    }
}
