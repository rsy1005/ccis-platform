<?php

namespace App\Services\Expert;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysExpert;
use App\Services\Expert\Support\ExpertOperationLogger;

/**
 * 重置登录密码（PUT /api/v1/experts/{id}/password）。
 */
class ExpertPasswordService
{
    public function __construct(private readonly ExpertOperationLogger $logger) {}

    public function reset(string $expertId, string $password): void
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

        $account->password_hash = password_hash($password, PASSWORD_BCRYPT);
        $account->save();

        $this->logger->record($expert, '重置密码', "账号 {$account->login_name} 密码已重置");
    }
}
