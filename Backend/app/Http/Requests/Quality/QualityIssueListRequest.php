<?php

namespace App\Http\Requests\Quality;

use App\Http\Requests\BaseRequest;

/**
 * 质控问题列表（GET /api/v1/quality/issues，接口文档 06 4.1.1）。
 */
class QualityIssueListRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
            'dept' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'nullable', 'string', 'in:PENDING,PROCESSING,RESOLVED,CLOSED'],
        ];
    }

    public function messages(): array
    {
        return [
            'pageSize.max' => 'pageSize 最大为 100',
            'status.in' => '问题状态取值非法',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'keyword' => $this->keyword(),
            'dept' => $this->input('dept'),
            'status' => $this->input('status'),
        ];
    }
}
