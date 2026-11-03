<?php

namespace App\Enums\Org;

use App\Enums\Concerns\EnumHelpers;

/**
 * 科室状态（org_department.status）。
 */
enum DepartmentStatus: string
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
