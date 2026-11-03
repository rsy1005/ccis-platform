<?php

namespace App\Http\Requests\User;

use App\Http\Requests\BaseRequest;

/**
 * 重置密码（PUT /api/v1/users/{userId}/password）。
 */
class ResetPasswordRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'newPassword' => ['required', 'string', 'min:8', 'max:64'],
        ];
    }
}
