<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Support\SystemConfig\PermissionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 当前用户的角色与页面权限解析（RBAC 页面级授权）。
 *
 * 数据来源：
 *   sys_user_role → sys_role（启用且未删除）→ sys_role_page → sys_permission_page.name
 *
 * ADMIN 角色兜底：拥有 ADMIN 角色的用户视为拥有全部页面权限。
 * 权限表异常时按「无权限」处理（fail-closed），不因配置表故障放行。
 */
class UserPermissionResolver
{
    public const ADMIN_ROLE = 'ADMIN';

    /**
     * 用户角色编码（按角色排序号升序）。
     *
     * @return array<int, string>
     */
    public function roleCodes(User $user): array
    {
        try {
            return DB::table('sys_user_role as ur')
                ->join('sys_role as r', 'r.id', '=', 'ur.role_id')
                ->where('ur.user_id', (int) $user->id)
                ->where('ur.model_type', 'user')
                ->whereNull('r.deleted_at')
                ->where('r.status', 'ENABLED')
                ->orderBy('r.sort_no')
                ->orderBy('r.id')
                ->pluck('r.name')
                ->unique()
                ->values()
                ->all();
        } catch (Throwable $e) {
            $this->logFailure($user, $e);

            return [];
        }
    }

    /**
     * 是否拥有 ADMIN 角色（管理动作兜底放行）。
     */
    public function isAdmin(User $user): bool
    {
        return in_array(self::ADMIN_ROLE, $this->roleCodes($user), true);
    }

    /**
     * 页面权限码集合。ADMIN 返回目录全量，普通用户取角色已授权页面。
     *
     * @return array<int, string>
     */
    public function pageCodes(User $user): array
    {
        if (in_array(self::ADMIN_ROLE, $this->roleCodes($user), true)) {
            return PermissionCatalog::codes();
        }

        return $this->authorizedPageCodes($user);
    }

    /**
     * 是否命中任一页面权限码（空要求视为不限制）。
     *
     * @param  array<int, string>  $codes
     */
    public function hasAny(User $user, array $codes): bool
    {
        if ($codes === []) {
            return true;
        }

        if (in_array(self::ADMIN_ROLE, $this->roleCodes($user), true)) {
            return true;
        }

        return array_intersect($codes, $this->authorizedPageCodes($user)) !== [];
    }

    /**
     * 角色已授权的页面权限码。
     *
     * @return array<int, string>
     */
    private function authorizedPageCodes(User $user): array
    {
        try {
            return DB::table('sys_user_role as ur')
                ->join('sys_role as r', 'r.id', '=', 'ur.role_id')
                ->join('sys_role_page as rp', 'rp.role_id', '=', 'r.id')
                ->join('sys_permission_page as p', 'p.id', '=', 'rp.permission_id')
                ->where('ur.user_id', (int) $user->id)
                ->where('ur.model_type', 'user')
                ->whereNull('r.deleted_at')
                ->where('r.status', 'ENABLED')
                ->pluck('p.name')
                ->unique()
                ->values()
                ->all();
        } catch (Throwable $e) {
            $this->logFailure($user, $e);

            return [];
        }
    }

    private function logFailure(User $user, Throwable $e): void
    {
        Log::channel('exception')->error('用户权限查询失败', [
            'user_id' => $user->id,
            'message' => $e->getMessage(),
        ]);
    }
}
