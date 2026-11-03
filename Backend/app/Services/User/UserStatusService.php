<?php

namespace App\Services\User;

use App\Enums\ResponseCode;
use App\Enums\Sys\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\SysUser;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 启用/停用账号（PUT /api/v1/users/{userId}/status）。
 *
 * 停用即踢下线：失效 sys_refresh_token 全部令牌。
 */
class UserStatusService
{
    /**
     * @return array<string, mixed>
     */
    public function toggle(string $userId, string $targetStatus): array
    {
        $user = SysUser::query()->lockForUpdate()->find((int) $userId);

        if ($user === null) {
            throw new BusinessException('人员不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $currentUserId = RequestContext::userId();
        if ((int) $user->id === (int) $currentUserId) {
            throw new BusinessException('不允许停用自己', ResponseCode::FORBIDDEN);
        }

        $target = UserStatus::from($targetStatus);
        $isDisabling = $target === UserStatus::DISABLED;
        $isChanging = $user->status !== $target->value;

        return DB::transaction(function () use ($user, $target, $isDisabling, $isChanging) {
            $user->status = $target->value;
            $user->updated_by = RequestContext::userId();
            $user->save();

            $tokenRevoked = false;
            if ($isDisabling && $isChanging) {
                $user->refreshTokens()->update(['revoked_at' => now()]);
                $tokenRevoked = true;
            }

            Log::channel('business')->info('切换账号状态', [
                'userId' => $user->id,
                'targetStatus' => $target->value,
                'isDisabling' => $isDisabling,
                'tokenRevoked' => $tokenRevoked,
            ]);

            return [
                'id' => (string) $user->id,
                'status' => $user->status,
                'tokenRevoked' => $tokenRevoked,
                'updatedAt' => $user->updated_at?->format('Y-m-d H:i:s'),
            ];
        });
    }
}
