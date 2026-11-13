<?php

namespace App\Services\Expert;

use App\Models\SysExpert;
use App\Models\User;
use App\Services\Expert\Support\ExpertOperationLogger;
use Illuminate\Support\Facades\DB;

/**
 * 删除专家（DELETE /api/v1/experts/{id}），同步软删除关联登录账号。
 */
class DeleteExpertService
{
    public function __construct(private readonly ExpertOperationLogger $logger) {}

    public function delete(string $expertId): void
    {
        $expert = SysExpert::query()->findOrFail((int) $expertId);

        $username = $expert->account?->login_name;

        DB::transaction(function () use ($expert, $username) {
            if ($expert->sys_user_id !== null) {
                User::query()->whereKey($expert->sys_user_id)->delete();
            }

            $expert->delete();

            $this->logger->record($expert, '删除专家', '删除账号 '.($username ?? '未开通'));
        });
    }
}
