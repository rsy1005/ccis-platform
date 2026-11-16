<?php

namespace App\Services\Auth;

use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 登录用户摘要组装（接口文档 05 §4.1.1）。
 *
 * 只拼登录页与全局头部需要的字段：
 * 身份信息 + 角色视图（角色编码/名称）+ 所属机构与科室。
 * 手机号等敏感信息不在登录摘要里返回。
 */
class AuthUserPresenter
{
    public function __construct(private readonly UserPermissionResolver $permissions) {}

    /**
     * @return array<string, mixed>
     */
    public function present(User $user): array
    {
        $org = $this->organizationName($user->org_id);
        $dept = $this->departmentName($user->dept_id);
        $roles = $this->roles($user);

        return [
            'id' => (string) $user->id,
            'loginName' => $user->login_name,
            'name' => $user->name,
            'occupation' => $user->occupation,
            'jobTitle' => $user->job_title,
            'orgId' => $user->org_id === null ? null : (string) $user->org_id,
            'orgName' => $org,
            'deptId' => $user->dept_id === null ? null : (string) $user->dept_id,
            'deptName' => $dept,
            'workArea' => $user->work_area,
            'roleCode' => $roles[0]['code'] ?? null,
            'roles' => $roles,
            'pages' => $this->permissions->pageCodes($user),
        ];
    }

    /**
     * 角色列表：sys_user_role 关联 sys_role，取启用且未删除的角色。
     *
     * @return array<int, array{id: string, code: string, name: string}>
     */
    public function roles(User $user): array
    {
        return DB::table('sys_user_role as ur')
            ->join('sys_role as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.user_id', $user->id)
            ->where('ur.model_type', 'user')
            ->whereNull('r.deleted_at')
            ->where('r.status', 'ENABLED')
            ->orderBy('r.sort_no')
            ->orderBy('r.id')
            ->get(['r.id', 'r.name', 'r.display_name'])
            ->map(fn ($role) => [
                'id' => (string) $role->id,
                'code' => $role->name,
                'name' => $role->display_name,
            ])
            ->all();
    }

    private function organizationName(mixed $orgId): ?string
    {
        if ($orgId === null) {
            return null;
        }

        return OrgOrganization::query()
            ->whereKey((int) $orgId)
            ->value('name');
    }

    private function departmentName(mixed $deptId): ?string
    {
        if ($deptId === null) {
            return null;
        }

        return OrgDepartment::query()
            ->whereKey((int) $deptId)
            ->value('name');
    }
}
