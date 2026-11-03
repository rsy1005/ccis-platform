<?php

namespace App\Services\Message;

use App\Http\Requests\Message\MessageListRequest;
use App\Models\MsgMessage;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * 消息列表（接口文档 02 §4.1.6）。
 *
 * 只查当前接收人的消息；时间统一返回 createdAt（前端自行格式化）。
 */
class MessageListService
{
    public function __construct(private readonly MessageUnreadService $unreadService) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(MessageListRequest $request, int $userId): array
    {
        $query = MsgMessage::query()
            ->where('receiver_id', $userId)
            ->select([
                'id', 'category', 'level', 'title', 'description',
                'biz_type', 'biz_id', 'target_path', 'target_query',
                'read_at', 'created_at',
            ]);

        $this->applyFilters($query, $request);

        $query->orderByDesc('created_at')->orderByDesc('id');

        $pagination = $request->paginationData();
        $paginator = $query->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $unread = $this->unreadService->handle($userId);

        $result = PageResult::from($paginator);
        $result['unreadCount'] = $unread['unreadCount'];
        $result['categoryUnread'] = $unread['categoryUnread'];
        $result['list'] = array_map(
            fn (MsgMessage $message) => $this->mapMessage($message),
            $paginator->items()
        );

        return $result;
    }

    private function applyFilters(Builder $query, MessageListRequest $request): void
    {
        $category = $request->input('category');
        if (is_string($category) && $category !== '') {
            $query->where('category', $category);
        }

        $level = $request->input('level');
        if (is_string($level) && $level !== '') {
            $query->where('level', $level);
        }

        $read = $request->input('read');
        if ($read !== null) {
            $read ? $query->whereNotNull('read_at') : $query->whereNull('read_at');
        }

        $pattern = LikePattern::contains($request->keyword());
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('title', 'like', $pattern)
                    ->orWhere('description', 'like', $pattern);
            });
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function mapMessage(MsgMessage $message): array
    {
        return [
            'id' => (string) $message->id,
            'category' => $message->category?->value,
            'level' => $message->level?->value,
            'title' => $message->title,
            'description' => $message->description,
            'read' => $message->read_at !== null,
            'readAt' => $message->read_at?->format('Y-m-d H:i:s'),
            'bizType' => $message->biz_type,
            'bizId' => $message->biz_id !== null ? (string) $message->biz_id : null,
            'targetPath' => $message->target_path,
            'targetQuery' => $message->target_query,
            'createdAt' => $message->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
