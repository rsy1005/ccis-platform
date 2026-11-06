<?php

namespace App\Http\Requests\GrassrootsMonitor;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 基层监护汇总查询参数（接口文档 02 §4.6.1）。
 */
class GrassrootsMonitorSummaryRequest extends BaseRequest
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [];
    }
}
