<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 救护车状态（ems_ambulance.status）。
 */
enum AmbulanceStatus: string
{
    use EnumHelpers;

    case STANDBY = 'STANDBY';
    case DISPATCHED = 'DISPATCHED';
    case ON_SCENE = 'ON_SCENE';
    case RETURNING = 'RETURNING';
    case OFFLINE = 'OFFLINE';
    case MAINTENANCE = 'MAINTENANCE';

    public function label(): string
    {
        return match ($this) {
            self::STANDBY => '待命',
            self::DISPATCHED => '已派车',
            self::ON_SCENE => '已到场',
            self::RETURNING => '返程中',
            self::OFFLINE => '离线',
            self::MAINTENANCE => '维修中',
        };
    }
}
