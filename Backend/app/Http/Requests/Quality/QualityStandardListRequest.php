<?php

namespace App\Http\Requests\Quality;

use App\Http\Requests\BaseRequest;

/**
 * 质控标准列表（GET /api/v1/quality/standards，接口文档 06 4.2.1）。
 */
class QualityStandardListRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
            'category' => ['sometimes', 'nullable', 'string', 'max:50'],
            'enabled' => ['sometimes', 'nullable', 'integer', 'in:0,1'],
        ];
    }

    public function messages(): array
    {
        return [
            'pageSize.max' => 'pageSize 最大为 100',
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
            'category' => $this->input('category'),
            'enabled' => $this->input('enabled'),
        ];
    }
}
