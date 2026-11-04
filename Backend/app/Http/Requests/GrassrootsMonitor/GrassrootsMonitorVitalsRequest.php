<?php

namespace App\Http\Requests\GrassrootsMonitor;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\StandardPagination;
use App\Rules\Id;

/**
 * 体征一览查询参数（接口文档 02 §4.6.2）。
 */
class GrassrootsMonitorVitalsRequest extends BaseRequest
{
    use StandardPagination;

    /** 严重程度枚举（bed_admission.severity CHECK 约束） */
    public const SEVERITIES = ['CRITICAL', 'ATTENTION', 'STABLE'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'institutionId' => ['nullable', new Id('机构 ID 格式不正确')],
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'deptId' => ['nullable', new Id('科室 ID 格式不正确')],
            'severity' => ['nullable', 'string', 'in:'.implode(',', self::SEVERITIES)],
            'keyword' => ['nullable', 'string', 'max:100'],
            'updatedSince' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'severity.in' => '严重程度取值不正确',
            'updatedSince.date_format' => 'updatedSince 格式须为 YYYY-MM-DD HH:MM:SS',
        ]);
    }
}
