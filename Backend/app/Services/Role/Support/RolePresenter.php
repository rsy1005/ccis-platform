<?php

namespace App\Services\Role\Support;

use App\Models\SysRole;
use Illuminate\Support\Facades\DB;

/**
 * 角色对外结构组装。
 */
class RolePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function format(SysRole $role, ?int $userCount = null): array
    {
        $role->loadMissing('permissions:id,name');

        return [
            'id' => (string) $role->id,
            'code' => $role->name,
            'name' => $role->display_name,
            'description' => $role->description,
            'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            'userCount' => $userCount ?? $this->userCount((int) $role->id),
            'version' => RoleVersion::of($role),
            'updatedAt' => $role->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 批量取角色用户数，避免列表接口 N+1。
     *
     * @param  array<int, int|string>  $roleIds
     * @return array<int, int> roleId => 用户数
     */
    public function userCounts(array $roleIds): array
    {
        if ($roleIds === []) {
            return [];
        }

        $rows = DB::table('sys_user_role')
            ->where('model_type', 'user')
            ->whereIn('role_id', $roleIds)
            ->selectRaw('role_id, count(*) as aggregate')
            ->groupBy('role_id')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row->role_id] = (int) $row->aggregate;
        }

        return $counts;
    }

    private function userCount(int $roleId): int
    {
        return (int) DB::table('sys_user_role')
            ->where('model_type', 'user')
            ->where('role_id', $roleId)
            ->count();
    }
}
