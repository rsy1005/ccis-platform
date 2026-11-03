<?php

namespace App\Services\User;

use App\Enums\ResponseCode;
use App\Enums\Sys\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\SysRole;
use App\Models\SysUser;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * 医务人员列表（GET /api/v1/users）。
 */
class UserListService
{
    /**
     * @return array<string, mixed>
     */
    public function list(array $filters, int $pageNum, int $pageSize): array
    {
        $query = SysUser::query()
            ->with(['org:id,name', 'dept:id,name'])
            ->withCount(['roles']);

        // keyword：登录名 / 姓名 / 手机号 三字段 OR LIKE
        if (! empty($filters['keyword'])) {
            $keyword = LikePattern::contains($filters['keyword']);
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('login_name', 'like', $keyword)
                    ->orWhere('name', 'like', $keyword)
                    ->orWhere('phone', 'like', $keyword);
            });
        }

        if (! empty($filters['orgId'])) {
            $query->where('org_id', $filters['orgId']);
        }

        if (! empty($filters['deptId'])) {
            $query->where('dept_id', $filters['deptId']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // 角色编码过滤：命中任一即返回（roleCodes 按 sort_no 排序返回）
        if (! empty($filters['roleCode'])) {
            $query->whereHas('roles', function (Builder $q) use ($filters) {
                $q->where('sys_role.name', $filters['roleCode'])
                    ->whereNull('sys_role.deleted_at');
            });
        }

        $paginator = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($pageSize, ['*'], 'pageNum', $pageNum);

        $list = $paginator->getCollection()
            ->map(fn (SysUser $user) => $this->format($user))
            ->all();

        return PageResult::from($paginator, $list);
    }

    /**
     * @return array<string, mixed>
     */
    public function format(SysUser $user): array
    {
        $roles = $user->roles()
            ->orderBy('sys_role.sort_no')
            ->get();

        return [
            'id' => (string) $user->id,
            'loginName' => $user->login_name,
            'name' => $user->name,
            'phone' => $user->phone,
            'occupation' => $user->occupation,
            'jobTitle' => $user->job_title,
            'orgId' => $user->org_id ? (string) $user->org_id : null,
            'orgName' => $user->org?->name,
            'deptId' => $user->dept_id ? (string) $user->dept_id : null,
            'deptName' => $user->dept?->name,
            'status' => $user->status,
            'roleCodes' => $roles->pluck('name')->values()->all(),
            'roleNames' => $roles->pluck('display_name')->values()->all(),
            'lastLoginAt' => $user->last_login_at?->format('Y-m-d H:i:s'),
            'createdAt' => $user->created_at?->format('Y-m-d H:i:s'),
            'updatedAt' => $user->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
