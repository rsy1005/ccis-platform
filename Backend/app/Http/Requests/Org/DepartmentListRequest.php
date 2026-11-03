<?php

namespace App\Http\Requests\Org;

use App\Enums\Org\DepartmentStatus;
use App\Enums\Org\DepartmentType;
use App\Http\Requests\BaseRequest;

/**
 * 科室列表（GET /api/v1/departments，接口文档 06 §4.13.1 / 03 §4.5.1）。
 */
class DepartmentListRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'pageNum' => array_merge($this->paginationRules()['pageNum'], ['bail']),
            'pageSize' => array_merge($this->paginationRules()['pageSize'], ['bail']),
            'orgId' => ['required', 'integer', 'min:1'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
            'type' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', DepartmentType::values())],
            'status' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', DepartmentStatus::values())],
        ];
    }

    public function messages(): array
    {
        return $this->paginationMessages() + [
            'orgId.required' => '所属机构（orgId）不能为空',
            'orgId.integer' => '所属机构 ID 必须为整数',
            'type.in' => '科室类型不合法',
            'status.in' => '科室状态不合法',
        ];
    }

    public function filters(): array
    {
        return [
            'orgId' => $this->input('orgId'),
            'keyword' => $this->keyword(),
            'type' => $this->input('type'),
            'status' => $this->input('status'),
        ];
    }
}
