<?php

namespace App\Http\Requests\Role;

use App\Http\Requests\BaseRequest;

/**
 * 新增角色（POST /api/v1/roles）。
 */
class CreateRoleRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[A-Z][A-Z0-9_]{1,31}$/'],
            'name' => ['required', 'string', 'min:2', 'max:20'],
            'description' => ['sometimes', 'nullable', 'string', 'max:200'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => '角色编码需以大写字母开头，仅含大写字母、数字与下划线，长度 2-32 位',
            'name.min' => '角色名称至少 2 个字',
            'name.max' => '角色名称最多 20 个字',
            'description.max' => '角色职责描述最长 200 字',
        ];
    }

    /**
     * 角色编码统一大写归一。
     */
    public function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }
    }
}
