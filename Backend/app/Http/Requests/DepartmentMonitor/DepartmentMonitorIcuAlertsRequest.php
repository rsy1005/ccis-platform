<?php

namespace App\Http\Requests\DepartmentMonitor;

use App\Enums\IcuAlertStatus;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * ICU 预警筛查列表查询参数（接口文档 02 §4.2.4）。
 */
class DepartmentMonitorIcuAlertsRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['status', 'severity'] as $key) {
            $value = $this->input($key);
            if (is_string($value)) {
                $this->merge([$key => strtoupper($value)]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'deptId' => ['nullable', new Id('科室 ID 格式不正确')],
            'status' => ['nullable', IcuAlertStatus::rule()],
            // mon_icu_alert 无 severity 字段（依赖分析 §6 #1），仅接收、暂不参与过滤
            'severity' => ['nullable', 'string', 'max:32'],
            'keyword' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'status' => 'ICU 预警筛查状态不正确',
            'keyword.max' => '关键字长度不能超过 100',
        ]);
    }
}