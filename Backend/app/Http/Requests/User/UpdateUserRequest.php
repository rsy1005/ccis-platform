<?php

namespace App\Http\Requests\User;

use App\Enums\Ems\Gender;
use App\Enums\Sys\Occupation;
use App\Http\Requests\BaseRequest;

/**
 * 更新人员信息（PUT /api/v1/users/{userId}）。
 *
 * 白名单字段：不开放修改 loginName 和密码。
 */
class UpdateUserRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'nullable', 'string', 'max:64'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:128'],
            'gender' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', Gender::values())],
            'jobTitle' => ['sometimes', 'nullable', 'string', 'max:64'],
            'occupation' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', Occupation::values())],
            'deptId' => ['sometimes', 'nullable', 'integer', 'min:1', 'exists:org_department,id'],
            'workArea' => ['sometimes', 'nullable', 'string', 'max:64'],
            'defaultRoute' => ['sometimes', 'nullable', 'string', 'max:128'],
            // roleIds：不传不改，传空数组清空，传非空重建
            'roleIds' => ['sometimes', 'array'],
            'roleIds.*' => ['integer', 'min:1', 'exists:sys_role,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'deptId.exists' => '所属科室不存在',
            'roleIds.*.exists' => '角色不存在',
        ];
    }
}
