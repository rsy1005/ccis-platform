<?php

namespace App\Http\Requests\User;

use App\Enums\Sys\UserStatus;
use App\Http\Requests\BaseRequest;

/**
 * 启用/停用账号（PUT /api/v1/users/{userId}/status）。
 */
class UserStatusRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:' . implode(',', UserStatus::values())],
        ];
    }
}
