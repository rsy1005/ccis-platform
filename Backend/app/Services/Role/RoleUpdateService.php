<?php

namespace App\Services\Role;

use App\Models\SysRole;
use App\Services\Role\Support\RolePresenter;
use App\Services\Role\Support\RoleVersion;
use App\Support\Context\RequestContext;

/**
 * 编辑角色（PUT /api/v1/roles/{id}）。
 *
 * 仅可修改名称与职责描述；角色编码不可变，权限调整走保存权限接口。
 */
class RoleUpdateService
{
    public function __construct(private readonly RolePresenter $presenter) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function update(string $roleId, array $payload): array
    {
        $role = SysRole::query()->findOrFail((int) $roleId);

        RoleVersion::assertMatches($role, (int) $payload['version']);

        $role->display_name = trim((string) $payload['name']);
        $role->description = $payload['description'] ?? null;
        $role->updated_by = RequestContext::userId();
        $role->updated_at = RoleVersion::nextTimestamp($role);
        $role->save();

        return $this->presenter->format($role);
    }
}
