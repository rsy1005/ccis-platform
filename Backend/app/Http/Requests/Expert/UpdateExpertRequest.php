<?php

namespace App\Http\Requests\Expert;

use App\Enums\Sys\ExpertTitle;
use App\Http\Requests\BaseRequest;

/**
 * 编辑专家（PUT /api/v1/experts/{id}）。
 */
class UpdateExpertRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'phone' => ['required', 'string', 'regex:/^1\d{10}$/'],
            'title' => ['required', 'string', 'in:'.implode(',', ExpertTitle::values())],
            'dept' => ['sometimes', 'nullable', 'string', 'max:100'],
            'hospital' => ['sometimes', 'nullable', 'string', 'max:200'],
            'specialty' => ['sometimes', 'nullable', 'string', 'max:500'],
            'province' => ['sometimes', 'nullable', 'string', 'max:50'],
            'city' => ['sometimes', 'nullable', 'string', 'max:50'],
            'district' => ['sometimes', 'nullable', 'string', 'max:50'],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:50'],
            'email' => ['sometimes', 'nullable', 'email', 'max:128'],
            'remark' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => '手机号需为 1 开头的 11 位数字',
            'title.in' => '职称取值非法',
            'email.email' => '邮箱格式不正确',
        ];
    }
}
