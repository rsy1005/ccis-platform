<?php

namespace App\Services\Message;

use App\Enums\MessageCategory;
use App\Enums\MessageLevel;
use App\Models\MsgMessage;
use App\Support\Cache\CacheKey;
use App\Support\Cache\CacheStore;
use App\Support\Cache\CacheTtl;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 站内消息统一投递入口。
 *
 * 定位：业务模块（会诊、预警、任务…）只描述「发给谁、说什么、点开去哪」，
 * 幂等、落库、未读缓存失效都在这里收口，避免每个模块各写一套。
 *
 * 三条设计约束：
 *   1. 同步落库，不入队 —— 接收方页面 10 秒轮询，投递延迟必须为零；
 *      worker 是否在线不归本类假设，积压等于演示失败。
 *   2. 投递失败不影响主业务 —— 会诊发起成功与否不取决于一条站内消息，
 *      因此全流程 try/catch，失败只记 business 日志。
 *   3. 幂等两道闸 —— Redis SET NX 挡并发重复，库内存在性检查兜住 Redis 不可用
 *      与键过期后的重复调用。
 */
class MessageDispatcher
{
    /**
     * 投递一条站内消息。
     *
     * @param  string  $scene  同一业务对象的不同消息场景（invite / accept …），参与幂等判定
     * @param  array<string, mixed>|null  $targetQuery  前端跳转携带的 query
     * @return bool 实际落库返回 true；判定为重复投递或投递失败返回 false
     */
    public function dispatch(
        int $receiverId,
        MessageCategory $category,
        MessageLevel $level,
        string $title,
        string $description,
        string $bizType,
        ?int $bizId = null,
        ?string $targetPath = null,
        ?array $targetQuery = null,
        string $scene = '',
    ): bool {
        try {
            if ($bizId !== null && ! $this->acquireOnce($bizType, $bizId, $receiverId, $title, $scene)) {
                return false;
            }

            MsgMessage::query()->create([
                'receiver_id' => $receiverId,
                'category' => $category,
                'level' => $level,
                'title' => $title,
                'description' => $description,
                'biz_type' => $bizType,
                'biz_id' => $bizId,
                'target_path' => $targetPath,
                'target_query' => $targetQuery,
                'created_at' => now(),
            ]);

            // 只失效接收人自己的未读缓存，不广播、不批量清
            CacheStore::forget(CacheKey::messageUnread($receiverId));

            return true;
        } catch (Throwable $e) {
            Log::channel('business')->warning('站内消息投递失败，已忽略', [
                'receiver_id' => $receiverId,
                'biz_type' => $bizType,
                'biz_id' => $bizId,
                'title' => $title,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * 幂等占位：先抢 Redis 键，抢不到即视为已投递。
     *
     * Redis 不可用时 Cache::add 会抛异常，此时退回库内存在性检查，
     * 保证「缓存挂了」不会变成「重复投递」。
     *
     * 库内判重按 (接收人, 业务类型, 业务 ID, 标题) 四元组：
     * 同一会诊给同一人可能投递不同场景的消息（受邀 / 已接单），标题即场景标识。
     */
    private function acquireOnce(
        string $bizType,
        int $bizId,
        int $receiverId,
        string $title,
        string $scene
    ): bool {
        try {
            if (! Cache::add(
                CacheKey::messageSent($bizType, $bizId, $receiverId, $scene),
                1,
                CacheTtl::SHORT
            )) {
                return false;
            }
        } catch (Throwable) {
            // 缓存层故障：跳过占位，直接进入库内判重
        }

        return ! MsgMessage::query()
            ->where('receiver_id', $receiverId)
            ->where('biz_type', $bizType)
            ->where('biz_id', $bizId)
            ->where('title', $title)
            ->exists();
    }
}
