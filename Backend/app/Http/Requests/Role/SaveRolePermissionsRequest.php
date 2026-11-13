<?php

namespace App\Http\Requests\Role;

use App\Http\Requests\BaseRequest;

/**
 * 保存角色权限（PUT /api/v1/roles/{id}/permissions）。
 */
class SaveRolePermissionsRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'permissionCodes' => ['present', 'array'],
            'permissionCodes.*' => ['string', 'max:64'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'permissionCodes.present' => '权限集合不能为空，清空权限请传空数组',
            'version.required' => '缺少版本号，请刷新后重试',
            'version.integer' => '版本号必须为整数',
        ];
    }
}
