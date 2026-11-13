<?php

namespace App\Http\Requests\Expert;

use App\Http\Requests\BaseRequest;

/**
 * 专家操作日志查询（GET /api/v1/experts/operation-logs）。
 */
class ExpertOperationLogRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'pageSize.max' => 'pageSize 最大为 100',
        ];
    }

    /**
     * @return array{pageNum: int, pageSize: int}
     */
    public function paginationData(): array
    {
        return [
            'pageNum' => max(1, (int) $this->input('pageNum', 1)),
            'pageSize' => min(100, max(1, (int) $this->input('pageSize', 10))),
        ];
    }
}
