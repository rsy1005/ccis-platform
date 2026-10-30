<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 操作/登录日志结果（sys_operation_log.result、sys_login_log.result）。
 */
enum OperationResult: string
{
    use EnumHelpers;

    case SUCCESS = 'SUCCESS';
    case FAIL = 'FAIL';

    public function label(): string
    {
        return match ($this) {
            self::SUCCESS => '成功',
            self::FAIL => '失败',
        };
    }
}
