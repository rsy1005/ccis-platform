<?php

namespace App\Services\Role;

use App\Models\SysRole;
use App\Services\Role\Support\RolePresenter;
use App\Support\SystemConfig\PermissionCatalog;

/**
 * 角色权限查询（GET /roles/permissions、GET /roles/{id}/permissions）。
 */
class RolePermissionQueryService
{
    public function __construct(private readonly RolePresenter $presenter) {}

    /**
     * 全部可分配权限点。
     *
     * @return array<int, array<string, mixed>>
     */
    public function allPermissions(): array
    {
        return PermissionCatalog::all();
    }

    /**
     * 角色权限详情：角色信息 + 全部可分配权限点。
     *
     * @return array<string, mixed>
     */
    public function detail(string $roleId): array
    {
        $role = SysRole::query()->findOrFail((int) $roleId);

        return [
            'role' => $this->presenter->format($role),
            'allPermissions' => PermissionCatalog::all(),
        ];
    }
}
