<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;
use Carbon\CarbonInterface;

/**
 * 外部同步状态（ems_dispatch_task / ems_event / ems_ambulance.sync_status）。
 *
 * 数据库存 FAIL，接口文档对外展示 FAILED，转换集中在 apiLabel()。
 */
enum SyncStatus: string
{
    use EnumHelpers;

    case NONE = 'NONE';
    case OK = 'OK';
    case FAIL = 'FAIL';
    case STALE = 'STALE';

    public function label(): string
    {
        return match ($this) {
            self::NONE => '未同步',
            self::OK => '正常',
            self::FAIL => '失败',
            self::STALE => '已过期',
        };
    }

    public function apiLabel(): string
    {
        return $this === self::FAIL ? 'FAILED' : $this->value;
    }

    /**
     * 超过 5 分钟未更新视为过期（接口文档 4.2.4）。
     */
    public function isStaleAt(?CarbonInterface $syncedAt, int $staleMinutes = 5): bool
    {
        return $syncedAt !== null && $syncedAt->lt(now()->subMinutes($staleMinutes));
    }
}
