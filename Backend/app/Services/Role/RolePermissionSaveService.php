<?php

namespace App\Services\Role;

use App\Models\SysRole;
use App\Services\Role\Support\PermissionRepository;
use App\Services\Role\Support\RolePresenter;
use App\Services\Role\Support\RoleVersion;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;

/**
 * 保存角色权限（PUT /api/v1/roles/{id}/permissions）。
 *
 * 全量覆盖：permissionCodes 完全替换原权限集合，空数组表示清空。
 */
class RolePermissionSaveService
{
    public function __construct(
        private readonly RolePresenter $presenter,
        private readonly PermissionRepository $permissions,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function save(string $roleId, array $payload): array
    {
        $role = SysRole::query()->findOrFail((int) $roleId);

        RoleVersion::assertMatches($role, (int) $payload['version']);

        $permissionIds = $this->permissions->idsForCodes($payload['permissionCodes']);

        DB::transaction(function () use ($role, $permissionIds) {
            $role->permissions()->sync($permissionIds);
            $role->updated_by = RequestContext::userId();
            $role->updated_at = RoleVersion::nextTimestamp($role);
            $role->save();
        });

        return $this->presenter->format($role->fresh());
    }
}
