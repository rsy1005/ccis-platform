<?php

namespace App\Services\User;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysUser;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 删除人员（DELETE /api/v1/users/{id}）。
 *
 * 软删除：置 deleted_at 并清理用户-角色关联；
 * 登录名保留原值、不允许新账号复用；不允许删除自己。
 */
class DeleteUserService
{
    /**
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        $user = SysUser::withTrashed()->lockForUpdate()->find((int) $id);

        if ($user === null) {
            throw new BusinessException('人员不存在', ResponseCode::DATA_NOT_FOUND);
        }

        if ((int) $user->id === (int) RequestContext::userId()) {
            throw new BusinessException('不允许删除自己', ResponseCode::FORBIDDEN);
        }

        return DB::transaction(function () use ($user) {
            $user->roles()->detach();
            $user->updated_by = RequestContext::userId();
            $user->delete();

            Log::channel('business')->info('删除人员（软删）', [
                'userId' => $user->id,
                'loginName' => $user->login_name,
            ]);

            return [
                'id' => (string) $user->id,
                'deleted' => true,
            ];
        });
    }
}
