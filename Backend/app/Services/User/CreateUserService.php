<?php

namespace App\Services\User;

use App\Enums\ResponseCode;
use App\Enums\Sys\EmploymentStatus;
use App\Enums\Sys\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\SysUser;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 创建医务人员账号（POST /api/v1/users）。
 */
class CreateUserService
{
    public function __construct(private readonly UserListService $presenter) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(array $payload): array
    {
        $this->assertLoginNameUnique((string) $payload['loginName']);

        return DB::transaction(function () use ($payload) {
            $creatorId = RequestContext::userId();

            $user = SysUser::create([
                'login_name' => $payload['loginName'],
                'password_hash' => password_hash($payload['initialPassword'], PASSWORD_BCRYPT),
                'name' => $payload['name'],
                'phone' => $payload['phone'] ?? null,
                'email' => $payload['email'] ?? null,
                'gender' => $payload['gender'] ?? 'UNKNOWN',
                'job_title' => $payload['jobTitle'] ?? null,
                'occupation' => $payload['occupation'] ?? null,
                'org_id' => $payload['orgId'] ?? null,
                'dept_id' => $payload['deptId'] ?? null,
                'work_area' => $payload['workArea'] ?? null,
                'status' => UserStatus::ENABLED->value,
                'employment_status' => EmploymentStatus::ACTIVE->value,
                'created_by' => $creatorId,
                'updated_by' => $creatorId,
            ]);

            // 角色分配（空数组表示暂不分配）
            if (! empty($payload['roleIds'])) {
                $user->roles()->sync($payload['roleIds']);
            }

            Log::channel('business')->info('创建医务人员', [
                'userId' => $user->id,
                'loginName' => $user->login_name,
                'creatorId' => $creatorId,
            ]);

            return $this->presenter->format($user->fresh(['org', 'dept', 'roles'])) + [
                'createdAt' => $user->created_at?->format('Y-m-d H:i:s'),
            ];
        });
    }

    private function assertLoginNameUnique(string $loginName): void
    {
        $exists = SysUser::withTrashed()
            ->where('login_name', $loginName)
            ->exists();

        if ($exists) {
            throw new BusinessException(
                "登录名 {$loginName} 已被占用",
                ResponseCode::DATA_DUPLICATED
            );
        }
    }
}
