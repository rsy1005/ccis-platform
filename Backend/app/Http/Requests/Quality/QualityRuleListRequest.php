<?php

namespace App\Http\Requests\Quality;

use App\Http\Requests\BaseRequest;

/**
 * 质控规则列表（GET /api/v1/quality/rules，接口文档 06 4.3.1）。
 */
class QualityRuleListRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
            'severity' => ['sometimes', 'nullable', 'string', 'in:REMIND,WARNING,BLOCK'],
            'enabled' => ['sometimes', 'nullable', 'integer', 'in:0,1'],
        ];
    }

    public function messages(): array
    {
        return [
            'pageSize.max' => 'pageSize 最大为 100',
            'severity.in' => '严重度取值非法',
            'enabled.in' => '启停状态仅允许 0 / 1',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'keyword' => $this->keyword(),
            'severity' => $this->input('severity'),
            'enabled' => $this->input('enabled'),
        ];
    }
}
