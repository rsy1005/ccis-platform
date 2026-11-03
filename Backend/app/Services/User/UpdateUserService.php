<?php

namespace App\Services\User;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysUser;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 更新人员信息（PUT /api/v1/users/{userId}）。
 */
class UpdateUserService
{
    public function __construct(private readonly UserListService $presenter) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function update(string $userId, array $payload): array
    {
        $user = SysUser::query()->lockForUpdate()->find((int) $userId);

        if ($user === null) {
            throw new BusinessException('人员不存在', ResponseCode::DATA_NOT_FOUND);
        }

        return DB::transaction(function () use ($user, $payload) {
            $updatable = array_intersect_key($payload, array_flip([
                'name', 'phone', 'email', 'gender', 'jobTitle',
                'occupation', 'deptId', 'workArea', 'defaultRoute',
            ]));

            foreach ($updatable as $camel => $value) {
                $snake = strtolower(preg_replace('/[A-Z]/', '_$0', lcfirst($camel)));
                $user->$snake = $value;
            }

            $user->updated_by = RequestContext::userId();
            $user->save();

            // roleIds 显式传入才重建；不传表示不改角色
            if (array_key_exists('roleIds', $payload)) {
                $user->roles()->sync($payload['roleIds'] ?? []);
            }

            Log::channel('business')->info('更新医务人员', [
                'userId' => $user->id,
                'updaterId' => RequestContext::userId(),
            ]);

            return $this->presenter->format($user->fresh(['org', 'dept', 'roles']))
                + ['updatedAt' => $user->updated_at?->format('Y-m-d H:i:s')];
        });
    }
}
