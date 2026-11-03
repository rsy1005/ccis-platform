<?php

namespace App\Enums\Sys;

use App\Enums\Concerns\EnumHelpers;

/**
 * 职业（sys_user.occupation）。
 */
enum Occupation: string
{
    use EnumHelpers;

    case DOCTOR = 'DOCTOR';
    case NURSE = 'NURSE';
    case DISPATCHER = 'DISPATCHER';
    case ADMIN = 'ADMIN';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::DOCTOR => '医生',
            self::NURSE => '护士',
            self::DISPATCHER => '调度员',
            self::ADMIN => '管理员',
            self::OTHER => '其他',
        };
    }
}
