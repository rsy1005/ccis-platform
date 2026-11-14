<?php

namespace App\Http\Requests\Expert;

use App\Http\Requests\BaseRequest;

/**
 * 启用 / 禁用登录账号（PUT /api/v1/experts/{id}/account/status）。
 */
class ExpertAccountStatusRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'enabled.required' => '账号启停标识不能为空',
            'enabled.boolean' => '账号启停标识必须为布尔值',
        ];
    }
}
