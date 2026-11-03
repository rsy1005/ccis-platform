<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 设备采集状态（dev_device.collection_status）。
 */
enum DeviceCollectionStatus: string
{
    use EnumHelpers;

    case COLLECTING = 'COLLECTING';
    case STOPPED = 'STOPPED';
    case OFFLINE = 'OFFLINE';
    case UNKNOWN = 'UNKNOWN';

    public function label(): string
    {
        return match ($this) {
            self::COLLECTING => '采集中',
            self::STOPPED => '已停止',
            self::OFFLINE => '离线',
            self::UNKNOWN => '未知',
        };
    }
}
