<?php

namespace App\Http\Requests\Org;

use App\Enums\Org\DepartmentType;
use App\Http\Requests\BaseRequest;

/**
 * 修改科室（PUT /api/v1/departments/{id}，接口文档 06 §4.13.1 / 03 §4.5.4）。
 *
 * code / orgId 创建后不可修改，因此不在白名单内（传入也不会落库）。
 */
class UpdateDepartmentRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:64'],
            'type' => ['sometimes', 'required', 'string', 'in:' . implode(',', DepartmentType::values())],
            'chiefId' => ['sometimes', 'nullable', 'integer', 'min:1', 'exists:sys_user,id'],
            'isPublic' => ['sometimes', 'required', 'boolean'],
            'isWorkUnit' => ['sometimes', 'required', 'boolean'],
            'sortNo' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '科室名称不能为空',
            'type.in' => '科室类型不合法',
            'chiefId.exists' => '科室负责人不存在',
            'version.required' => '版本号（version）不能为空',
            'version.integer' => '版本号必须为整数',
        ];
    }
}
