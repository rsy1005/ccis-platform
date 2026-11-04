<?php

namespace App\Http\Requests\DepartmentMonitor;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 科室运行概况查询参数（接口文档 02 §4.2.3）。
 */
class DepartmentMonitorDepartmentsRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'keyword' => ['nullable', 'string', 'max:100'],
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'keyword.max' => '关键字长度不能超过 100',
        ]);
    }
}