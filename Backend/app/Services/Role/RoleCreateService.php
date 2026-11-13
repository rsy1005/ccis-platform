<?php

namespace App\Services\Role;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysRole;
use App\Services\Role\Support\PermissionRepository;
use App\Services\Role\Support\RolePresenter;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;

/**
 * 新增角色（POST /api/v1/roles）。
 */
class RoleCreateService
{
    public function __construct(
        private readonly RolePresenter $presenter,
        private readonly PermissionRepository $permissions,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(array $payload): array
    {
        $code = strtoupper(trim((string) $payload['code']));
        $this->assertCodeUnique($code);

        $permissionIds = $this->permissions->idsForCodes($payload['permissions'] ?? []);

        $role = DB::transaction(function () use ($payload, $code, $permissionIds) {
            $operatorId = RequestContext::userId();

            $role = SysRole::create([
                'name' => $code,
                'display_name' => trim((string) $payload['name']),
                'description' => $payload['description'] ?? null,
                'sort_no' => $this->nextSortNo(),
                'status' => 'ENABLED',
                'guard_name' => 'api',
                'created_by' => $operatorId,
                'updated_by' => $operatorId,
            ]);

            if ($permissionIds !== []) {
                $role->permissions()->sync($permissionIds);
            }

            return $role;
        });

        return $this->presenter->format($role);
    }

    private function nextSortNo(): int
    {
        return (int) SysRole::withTrashed()->max('sort_no') + 1;
    }

    private function assertCodeUnique(string $code): void
    {
        if (SysRole::withTrashed()->where('name', $code)->exists()) {
            throw new BusinessException("角色编码 {$code} 已存在，请更换后重试", ResponseCode::DATA_DUPLICATED);
        }
    }
}
