<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 同步状态（dev_device.sync_status 等外部镜像表共用）。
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
            self::OK => '同步正常',
            self::FAIL => '同步失败',
            self::STALE => '数据过期',
        };
    }
}
