<?php

namespace App\Http\Requests\User;

use App\Enums\Ems\Gender;
use App\Enums\Sys\Occupation;
use App\Http\Requests\BaseRequest;

/**
 * 创建医务人员账号（POST /api/v1/users）。
 */
class CreateUserRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'loginName' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:64'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:128'],
            'gender' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', Gender::values())],
            'jobTitle' => ['sometimes', 'nullable', 'string', 'max:64'],
            'occupation' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', Occupation::values())],
            'orgId' => ['sometimes', 'nullable', 'integer', 'min:1', 'exists:org_organization,id'],
            'deptId' => ['sometimes', 'nullable', 'integer', 'min:1', 'exists:org_department,id'],
            'workArea' => ['sometimes', 'nullable', 'string', 'max:64'],
            'initialPassword' => ['required', 'string', 'min:8', 'max:64'],
            'roleIds' => ['sometimes', 'array'],
            'roleIds.*' => ['integer', 'min:1', 'exists:sys_role,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'orgId.exists' => '所属机构不存在',
            'deptId.exists' => '所属科室不存在',
            'roleIds.*.exists' => '角色不存在',
        ];
    }

    /**
     * 登录名小写归一，与库里保持一致。
     */
    public function prepareForValidation(): void
    {
        if ($this->has('loginName')) {
            $this->merge([
                'loginName' => strtolower(trim((string) $this->input('loginName'))),
            ]);
        }
    }
}
