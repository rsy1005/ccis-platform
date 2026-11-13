<?php

namespace App\Http\Requests\Role;

use App\Http\Requests\BaseRequest;

/**
 * 编辑角色（PUT /api/v1/roles/{id}）。
 */
class UpdateRoleRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:20'],
            'description' => ['sometimes', 'nullable', 'string', 'max:200'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.min' => '角色名称至少 2 个字',
            'name.max' => '角色名称最多 20 个字',
            'description.max' => '角色职责描述最长 200 字',
            'version.required' => '缺少版本号，请刷新后重试',
            'version.integer' => '版本号必须为整数',
        ];
    }
}
