<?php

namespace App\Services\Role\Support;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysRole;
use Carbon\CarbonInterface;

/**
 * 角色数据版本号（保存权限时的乐观锁依据）。
 *
 * sys_role 无 version 列，故以 updated_at 的秒级时间戳映射版本号：
 * 保存时把 updated_at 推进（至少 +1 秒），保证版本号严格自增。
 */
final class RoleVersion
{
    public static function of(SysRole $role): int
    {
        if ($role->updated_at === null) {
            return 1;
        }

        return (int) $role->updated_at->format('YmdHis');
    }

    public static function assertMatches(SysRole $role, int $version): void
    {
        if (self::of($role) !== $version) {
            throw new BusinessException('权限已被他人修改，请刷新后重试', ResponseCode::DATA_VERSION_CONFLICT);
        }
    }

    /**
     * 保存时使用的时间戳：不早于当前时间，且比原 updated_at 至少前进 1 秒。
     */
    public static function nextTimestamp(SysRole $role): CarbonInterface
    {
        $now = now();

        if ($role->updated_at !== null && $now->lessThanOrEqualTo($role->updated_at)) {
            return $role->updated_at->copy()->addSecond();
        }

        return $now;
    }
}
