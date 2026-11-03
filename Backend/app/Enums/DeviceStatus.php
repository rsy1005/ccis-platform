<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 设备状态（dev_device.status）。
 */
enum DeviceStatus: string
{
    use EnumHelpers;

    case IDLE = 'IDLE';
    case BOUND = 'BOUND';
    case IN_USE = 'IN_USE';
    case MAINTENANCE = 'MAINTENANCE';

    public function label(): string
    {
        return match ($this) {
            self::IDLE => '空闲',
            self::BOUND => '已绑定',
            self::IN_USE => '使用中',
            self::MAINTENANCE => '维护中',
        };
    }
}
