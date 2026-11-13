<?php

namespace App\Services\Role;

use App\Models\SysRole;
use App\Services\Role\Support\RolePresenter;

/**
 * 角色权限列表（GET /api/v1/roles）。
 *
 * 不分页，返回全部角色；关键词与模块筛选由前端本地完成。
 */
class RoleListService
{
    public function __construct(private readonly RolePresenter $presenter) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(): array
    {
        $roles = SysRole::query()
            ->with('permissions:id,name')
            ->orderBy('sort_no')
            ->orderBy('id')
            ->get();

        $counts = $this->presenter->userCounts($roles->pluck('id')->all());

        return $roles
            ->map(fn (SysRole $role) => $this->presenter->format($role, $counts[(int) $role->id] ?? 0))
            ->all();
    }
}
