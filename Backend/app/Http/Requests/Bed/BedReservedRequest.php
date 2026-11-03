<?php

namespace App\Http\Requests\Bed;

use App\Http\Requests\BaseRequest;

/**
 * 预留床位列表查询参数（接口文档 4.3.7）。
 */
class BedReservedRequest extends BaseRequest
{
    public function rules(): array
    {
        return array_merge([
            'deptId' => ['nullable', 'string', 'max:191'],
            'keyword' => ['nullable', 'string', 'max:191'],
            'orgId' => ['nullable', 'string', 'max:191'],
        ], $this->paginationRules());
    }

    public function messages(): array
    {
        return array_merge([
            'deptId.string' => '科室ID格式不正确',
            'deptId.max' => '科室ID长度不能超过191个字符',
            'keyword.string' => '关键字格式不正确',
            'keyword.max' => '关键字长度不能超过191个字符',
            'orgId.string' => '机构ID格式不正确',
            'orgId.max' => '机构ID长度不能超过191个字符',
        ], $this->paginationMessages());
    }
}
