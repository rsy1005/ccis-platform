<?php

namespace App\Http\Requests\DepartmentMonitor;

use App\Http\Requests\BaseRequest;
use App\Models\OrgDepartment;
use App\Rules\Id;
use Closure;
use Illuminate\Validation\Rule;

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
            'orgId' => [
                'nullable',
                new Id('机构 ID 格式不正确'),
                Rule::exists('org_organization', 'id')->whereNull('deleted_at'),
            ],
            'deptId' => [
                'nullable',
                new Id('科室 ID 格式不正确'),
                Rule::exists('org_department', 'id')->whereNull('deleted_at'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $orgId = $this->input('orgId');
                    if ($orgId === null) {
                        return;
                    }

                    $belongs = OrgDepartment::query()
                        ->where('id', $value)
                        ->where('org_id', $orgId)
                        ->whereNull('deleted_at')
                        ->exists();

                    if (! $belongs) {
                        $fail('科室不属于该机构');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'orgId.exists' => '机构不存在',
            'deptId.exists' => '科室不存在',
        ];
    }
}
