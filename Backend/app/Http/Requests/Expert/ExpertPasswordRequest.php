<?php

namespace App\Http\Requests\Expert;

use App\Http\Requests\BaseRequest;

/**
 * 重置登录密码（PUT /api/v1/experts/{id}/password）。
 */
class ExpertPasswordRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:6', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => '新密码不能为空',
            'password.min' => '密码长度需为 6-32 位',
            'password.max' => '密码长度需为 6-32 位',
        ];
    }
}
