<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 设备类型（dev_device.device_type）。
 */
enum DeviceType: string
{
    use EnumHelpers;

    case MONITOR = 'MONITOR';
    case VENTILATOR = 'VENTILATOR';
    case INFUSION_PUMP = 'INFUSION_PUMP';
    case ECG = 'ECG';
    case BED_TERMINAL = 'BED_TERMINAL';
    case CAMERA = 'CAMERA';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::MONITOR => '监护仪',
            self::VENTILATOR => '呼吸机',
            self::INFUSION_PUMP => '输液泵',
            self::ECG => '心电图机',
            self::BED_TERMINAL => '床旁终端',
            self::CAMERA => '摄像头',
            self::OTHER => '其他',
        };
    }
}
