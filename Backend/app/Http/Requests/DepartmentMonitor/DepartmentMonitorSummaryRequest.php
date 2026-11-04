<?php

namespace App\Http\Requests\DepartmentMonitor;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 科室监控总览查询参数（接口文档 02 §4.2.1）。
 */
class DepartmentMonitorSummaryRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'deptId' => ['nullable', new Id('科室 ID 格式不正确')],
        ];
    }
}
