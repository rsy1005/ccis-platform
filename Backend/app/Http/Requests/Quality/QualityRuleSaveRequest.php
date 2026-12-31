<?php

namespace App\Http\Requests\Quality;

use App\Http\Requests\BaseRequest;

/**
 * 质控规则新增 / 编辑（POST、PUT /api/v1/quality/rules，接口文档 06 4.3.2 / 4.3.3）。
 *
 * condition_json 结构校验（指标注册表/操作符/数值阈值）在 RuleService 内完成，
 * 这里只做结构级校验。
 */
class QualityRuleSaveRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'standardId' => ['nullable', 'integer', 'min:1'],
            'severity' => ['required', 'string', 'in:REMIND,WARNING,BLOCK'],
            'condition' => ['required', 'array'],
            'condition.metric' => ['required', 'string', 'max:64'],
            'condition.operator' => ['required', 'string', 'max:8'],
            'condition.value' => ['required', 'numeric'],
            'remark' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '规则名称不能为空',
            'name.min' => '规则名称至少 2 个字',
            'name.max' => '规则名称最长 100 字',
            'severity.in' => '严重度取值非法（REMIND/WARNING/BLOCK）',
            'condition.required' => '规则条件不能为空',
            'condition.metric.required' => '规则指标不能为空',
            'condition.operator.required' => '规则操作符不能为空',
            'condition.value.required' => '规则阈值不能为空',
            'condition.value.numeric' => '规则阈值必须为数值',
            'remark.max' => '备注最长 500 字',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'name' => (string) $this->input('name'),
            'standard_id' => $this->filled('standardId') ? (int) $this->input('standardId') : null,
            'severity' => (string) $this->input('severity'),
            'condition_json' => [
                'metric' => (string) $this->input('condition.metric'),
                'operator' => (string) $this->input('condition.operator'),
                'value' => (float) $this->input('condition.value'),
            ],
            'remark' => $this->filled('remark') ? (string) $this->input('remark') : null,
        ];
    }
}
