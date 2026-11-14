<?php

namespace App\Services\Message;

use App\Enums\MessageCategory;
use App\Models\MsgMessage;
use App\Support\Cache\CacheKey;
use App\Support\Cache\CacheStore;
use App\Support\Cache\CacheTtl;

/**
 * 消息未读数（接口文档 02 §4.1.9）。
 *
 * 页头铃铛每页都会请求，按用户缓存；测试环境直查，避免缓存干扰断言。
 * 读操作完成后必须 forget，不能靠 TTL 自然过期（否则「点完已读铃铛还亮」）。
 *
 * 缓存统一走 CacheStore：Redis 不可用时降级为直查数据库，接口照常返回，
 * 不把缓存故障升级成消息中心不可用。
 */
class MessageUnreadService
{
    /**
     * @return array{unreadCount: int, categoryUnread: array<string, int>}
     */
    public function handle(int $userId): array
    {
        if (app()->environment('testing')) {
            return $this->compute($userId);
        }

        /** @var array{unreadCount: int, categoryUnread: array<string, int>} $result */
        $result = CacheStore::remember(
            $this->cacheKey($userId),
            CacheTtl::THIRTY_SECONDS,
            fn (): array => $this->compute($userId)
        );

        return $result;
    }

    /**
     * 读取操作后强制刷新：先失效缓存，再直查最新值。
     *
     * @return array{unreadCount: int, categoryUnread: array<string, int>}
     */
    public function fresh(int $userId): array
    {
        $this->forget($userId);

        return $this->compute($userId);
    }

    public function forget(int $userId): void
    {
        if (app()->environment('testing')) {
            return;
        }

        CacheStore::forget($this->cacheKey($userId));
    }

    /**
     * 聚合未读数：固定返回四类，未命中的分类补 0。
     *
     * @return array{unreadCount: int, categoryUnread: array<string, int>}
     */
    public function compute(int $userId): array
    {
        $categoryUnread = array_fill_keys(MessageCategory::values(), 0);

        $rows = MsgMessage::query()
            ->where('receiver_id', $userId)
            ->whereNull('read_at')
            ->selectRaw('category, COUNT(*) AS total')
            ->groupBy('category')
            ->get();

        foreach ($rows as $row) {
            $category = $row->category;
            $key = $category instanceof MessageCategory ? $category->value : (string) $category;

            if (array_key_exists($key, $categoryUnread)) {
                $categoryUnread[$key] = (int) $row->getAttribute('total');
            }
        }

        return [
            'unreadCount' => array_sum($categoryUnread),
            'categoryUnread' => $categoryUnread,
        ];
    }

    private function cacheKey(int $userId): string
    {
        return CacheKey::messageUnread($userId);
    }
}
