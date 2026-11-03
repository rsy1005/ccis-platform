<?php

namespace App\Http\Requests\Org;

use App\Enums\Org\DepartmentType;
use App\Http\Requests\BaseRequest;

/**
 * 新增科室（POST /api/v1/orgs/{orgId}/departments，接口文档 06 §4.13.1 / 03 §4.5.2）。
 */
class CreateDepartmentRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'type' => ['required', 'string', 'in:' . implode(',', DepartmentType::values())],
            'isPublic' => ['required', 'boolean'],
            'isWorkUnit' => ['required', 'boolean'],
            'code' => ['sometimes', 'nullable', 'string', 'max:32'],
            'chiefId' => ['sometimes', 'nullable', 'integer', 'min:1', 'exists:sys_user,id'],
            'sortNo' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '科室名称不能为空',
            'type.required' => '科室类型不能为空',
            'type.in' => '科室类型不合法',
            'isPublic.required' => '是否公共科室（isPublic）不能为空',
            'isWorkUnit.required' => '是否工作单位（isWorkUnit）不能为空',
            'chiefId.exists' => '科室负责人不存在',
        ];
    }
}
