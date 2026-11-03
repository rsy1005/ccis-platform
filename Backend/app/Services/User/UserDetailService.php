<?php

namespace App\Services\User;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysUser;

/**
 * 人员详情（GET /api/v1/users/{userId}）。
 */
class UserDetailService
{
    public function __construct(private readonly UserListService $presenter) {}

    /**
     * @return array<string, mixed>
     */
    public function show(string $userId): array
    {
        $user = SysUser::query()
            ->with(['org:id,name', 'dept:id,name'])
            ->withCount(['roles'])
            ->find((int) $userId);

        if ($user === null) {
            throw new BusinessException('人员不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $roles = $user->roles()
            ->orderBy('sys_role.sort_no')
            ->get()
            ->map(fn ($role) => [
                'id' => (string) $role->id,
                'code' => $role->name,
                'name' => $role->display_name,
            ])
            ->values()
            ->all();

        return [
            'id' => (string) $user->id,
            'loginName' => $user->login_name,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'gender' => $user->gender,
            'jobTitle' => $user->job_title,
            'occupation' => $user->occupation,
            'orgId' => $user->org_id ? (string) $user->org_id : null,
            'orgName' => $user->org?->name,
            'deptId' => $user->dept_id ? (string) $user->dept_id : null,
            'deptName' => $user->dept?->name,
            'workArea' => $user->work_area,
            'defaultRoute' => $user->default_route,
            'status' => $user->status,
            'employmentStatus' => $user->employment_status,
            'roles' => $roles,
            'lastLoginAt' => $user->last_login_at?->format('Y-m-d H:i:s'),
            'createdAt' => $user->created_at?->format('Y-m-d H:i:s'),
            'updatedAt' => $user->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
