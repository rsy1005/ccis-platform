<?php

namespace App\Services\Message;

use App\Models\MsgMessage;

/**
 * 消息单条已读（接口文档 02 §4.1.7）。
 *
 * 只能操作自己的消息（越权按 404 处理，不暴露他人消息是否存在）；重复标记幂等。
 */
class MessageReadService
{
    public function __construct(private readonly MessageUnreadService $unreadService) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(string $id, int $userId): array
    {
        /** @var MsgMessage $message */
        $message = MsgMessage::query()
            ->where('receiver_id', $userId)
            ->findOrFail($id);

        if ($message->read_at === null) {
            $message->read_at = now();
            $message->save();
        }

        $unread = $this->unreadService->fresh($userId);

        return [
            'id' => (string) $message->id,
            'read' => true,
            'readAt' => $message->read_at?->format('Y-m-d H:i:s'),
            'unreadCount' => $unread['unreadCount'],
        ];
    }
}
