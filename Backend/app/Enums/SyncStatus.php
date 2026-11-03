<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 外部数据同步状态（以接口文档 01 §4.5 为准）。
 *
 * OK / FAILED / NONE（排班无数据时返回 NONE）。
 */
enum SyncStatus: string
{
    use EnumHelpers;

    case OK = 'OK';
    case FAILED = 'FAILED';
    case NONE = 'NONE';

    public function label(): string
    {
        return match ($this) {
            self::OK => '正常',
            self::FAILED => '同步失败',
            self::NONE => '无数据',
        };
    }
}
