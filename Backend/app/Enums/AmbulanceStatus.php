<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 救护车任务状态（接口文档 01 §4.5 车辆监控）。
 *
 * 取值英文码入库，中文只作展示。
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
            self::ON_SCENE => '已到现场',
            self::RETURNING => '返程中',
            self::OFFLINE => '离线',
            self::MAINTENANCE => '维保',
        };
    }
}
