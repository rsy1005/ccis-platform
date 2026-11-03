<?php

namespace App\Http\Requests\Warning;

use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 重点关注患者列表查询参数（接口文档 02 §4.1.5）。
 */
class FocusPatientRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['severity', 'status'] as $key) {
            $value = $this->input($key);
            if (is_string($value)) {
                $this->merge([$key => strtoupper($value)]);
            }
        }

        $onlyFocus = $this->input('onlyFocus');
        if (is_string($onlyFocus)) {
            $this->merge(['onlyFocus' => filter_var($onlyFocus, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)]);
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
            'keyword' => ['nullable', 'string', 'max:64'],
            'onlyFocus' => ['nullable', 'boolean'],
            'severity' => ['nullable', WarningSeverity::rule()],
            'status' => ['nullable', WarningStatus::rule()],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'keyword.max' => '关键字最长 64 个字符',
            'onlyFocus.boolean' => 'onlyFocus 必须为布尔值',
            'severity' => '严重程度不正确',
            'status' => '预警状态不正确',
        ]);
    }
}
