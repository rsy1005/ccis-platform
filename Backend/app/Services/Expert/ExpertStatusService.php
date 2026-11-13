<?php

namespace App\Services\Expert;

use App\Enums\Sys\UserStatus;
use App\Models\SysExpert;
use App\Models\User;
use App\Services\Expert\Support\ExpertOperationLogger;
use App\Services\Expert\Support\ExpertPresenter;
use Illuminate\Support\Facades\DB;

/**
 * 停用 / 恢复专家（PUT /api/v1/experts/{id}/status）。
 *
 * 专家在册状态与关联账号启停状态必须保持一致。
 */
class ExpertStatusService
{
    public function __construct(
        private readonly ExpertPresenter $presenter,
        private readonly ExpertOperationLogger $logger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function update(string $expertId, int $status): array
    {
        $expert = SysExpert::query()->findOrFail((int) $expertId);

        DB::transaction(function () use ($expert, $status) {
            $expert->status = $status;
            $expert->save();

            $enabled = $status === SysExpert::STATUS_ACTIVE;

            if ($expert->sys_user_id !== null) {
                User::query()
                    ->whereKey($expert->sys_user_id)
                    ->update(['status' => $enabled ? UserStatus::ENABLED->value : UserStatus::DISABLED->value]);
            }

            $this->logger->record(
                $expert,
                $enabled ? '恢复在册' : '停用专家',
                $expert->sys_user_id === null
                    ? '未开通登录账号，仅更新在册状态'
                    : '登录账号已同步'.($enabled ? '启用' : '禁用')
            );
        });

        return $this->presenter->format($expert->fresh());
    }
}
