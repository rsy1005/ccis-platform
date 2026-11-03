<?php

namespace App\Http\Requests\DepartmentMonitor;

use App\Enums\InterventionStatus;
use App\Http\Requests\BaseRequest;

/**
 * 待预测与干预记录查询参数（接口文档 02 §4.2.5）。
 */
class DepartmentMonitorInterventionsRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        $value = $this->input('status');
        if (is_string($value)) {
            $this->merge(['status' => strtoupper($value)]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'status' => ['nullable', InterventionStatus::rule()],
            'keyword' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'status' => '干预记录状态不正确',
            'keyword.max' => '关键字长度不能超过 100',
        ]);
    }
}