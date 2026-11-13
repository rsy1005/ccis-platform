<?php

namespace App\Services\Expert;

use App\Enums\ResponseCode;
use App\Enums\Sys\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\SysExpert;
use App\Services\Expert\Support\ExpertOperationLogger;
use App\Services\Expert\Support\ExpertPresenter;

/**
 * 启用 / 禁用登录账号（PUT /api/v1/experts/{id}/account/status）。
 *
 * 只调整账号启停，不改专家在册状态。
 */
class ExpertAccountStatusService
{
    public function __construct(
        private readonly ExpertPresenter $presenter,
        private readonly ExpertOperationLogger $logger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function update(string $expertId, bool $enabled): array
    {
        $expert = SysExpert::query()->findOrFail((int) $expertId);
        $account = $expert->account;

        if ($account === null) {
            throw new BusinessException(
                '该专家暂无登录账号，请刷新后重试',
                ResponseCode::DATA_NOT_FOUND,
                null,
                404
            );
        }

        $account->status = $enabled ? UserStatus::ENABLED->value : UserStatus::DISABLED->value;
        $account->save();

        $this->logger->record(
            $expert,
            $enabled ? '启用账号' : '禁用账号',
            "账号 {$account->login_name} 已".($enabled ? '启用' : '禁用')
        );

        return $this->presenter->format($expert->fresh());
    }
}
