<?php

namespace App\Enums\Sys;

use App\Enums\Concerns\EnumHelpers;

/**
 * 账号状态（sys_user.status）。
 */
enum UserStatus: string
{
    use EnumHelpers;

    case ENABLED = 'ENABLED';
    case DISABLED = 'DISABLED';

    public function label(): string
    {
        return match ($this) {
            self::ENABLED => '启用',
            self::DISABLED => '停用',
        };
    }

    public function isEnabled(): bool
    {
        return $this === self::ENABLED;
    }
}
