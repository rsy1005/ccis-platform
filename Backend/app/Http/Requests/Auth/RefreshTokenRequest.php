<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 刷新访问令牌请求（接口文档 05 §4.1.3）。
 *
 * 刷新令牌在 body 里传明文，服务端只按哈希查库。
 */
class RefreshTokenRequest extends FormRequest
{
    /**
     * 参数校验与授权分离：凭刷新令牌本身换发，不需要访问令牌。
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
            'refreshToken' => ['required', 'string', 'max:128'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'refreshToken.required' => '刷新令牌不能为空',
            'refreshToken.max' => '刷新令牌格式不正确',
        ];
    }
}
