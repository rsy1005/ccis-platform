<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 登录请求（接口文档 05 §4.1.1）。
 *
 * 密码明文只用于本次校验，不落库、不写日志
 * （日志侧由 SensitiveData 按键名统一剔除 password）。
 */
class LoginRequest extends FormRequest
{
    /**
     * 参数校验与授权分离：登录接口本身不鉴权。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'loginName' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'loginName.required' => '登录名不能为空',
            'loginName.max' => '登录名长度不能超过 64 个字符',
            'password.required' => '密码不能为空',
            'password.max' => '密码长度不能超过 72 个字符',
        ];
    }
}
