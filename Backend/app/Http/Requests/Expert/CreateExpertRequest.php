<?php

namespace App\Http\Requests\Expert;

use App\Enums\Sys\ExpertTitle;
use App\Http\Requests\BaseRequest;

/**
 * 新增专家（POST /api/v1/experts），同步开通登录账号。
 */
class CreateExpertRequest extends BaseRequest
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
            'username' => ['required', 'string', 'regex:/^[A-Za-z][A-Za-z0-9_]{3,19}$/'],
            'password' => ['required', 'string', 'min:6', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => '手机号需为 1 开头的 11 位数字',
            'title.in' => '职称取值非法',
            'email.email' => '邮箱格式不正确',
            'username.regex' => '登录账号需 4-20 位，字母开头，仅含字母、数字与下划线',
            'password.min' => '密码长度需为 6-32 位',
        ];
    }

    /**
     * 登录账号小写归一，与 sys_user 保持一致。
     */
    public function prepareForValidation(): void
    {
        if ($this->has('username')) {
            $this->merge([
                'username' => strtolower(trim((string) $this->input('username'))),
            ]);
        }
    }
}
