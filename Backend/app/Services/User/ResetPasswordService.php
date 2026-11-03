<?php

namespace App\Services\User;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysUser;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 重置密码（PUT /api/v1/users/{userId}/password）。
 *
 * 重置后立即失效该用户全部已签发 Token，要求重新登录。
 */
class ResetPasswordService
{
    /**
     * @return array<string, mixed>
     */
    public function reset(string $userId, string $newPassword): array
    {
        $user = SysUser::query()->lockForUpdate()->find((int) $userId);

        if ($user === null) {
            throw new BusinessException('人员不存在', ResponseCode::DATA_NOT_FOUND);
        }

        return DB::transaction(function () use ($user, $newPassword) {
            $user->password_hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $user->updated_by = RequestContext::userId();
            $user->save();

            $user->refreshTokens()->update(['revoked_at' => now()]);

            Log::channel('business')->info('重置密码', [
                'userId' => $user->id,
                'operatorId' => RequestContext::userId(),
                // 不记录密码值
            ]);

            return [
                'id' => (string) $user->id,
                'passwordReset' => true,
                'tokenRevoked' => true,
                'updatedAt' => $user->updated_at?->format('Y-m-d H:i:s'),
            ];
        });
    }
}
