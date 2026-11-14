<?php

namespace App\Http\Requests\Expert;

use App\Enums\Sys\ExpertTitle;
use App\Http\Requests\BaseRequest;

/**
 * 专家列表（GET /api/v1/experts）。
 *
 * 分页默认 10 条（专家管理接口文档统一约定），上限 100。
 */
class ExpertListRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
            'dept' => ['sometimes', 'nullable', 'string', 'max:64'],
            'title' => ['sometimes', 'nullable', 'string', 'in:'.implode(',', ExpertTitle::values())],
            'status' => ['sometimes', 'nullable', 'integer', 'in:0,1'],
        ];
    }

    public function messages(): array
    {
        return [
            'pageSize.max' => 'pageSize 最大为 100',
            'title.in' => '职称取值非法',
            'status.in' => '在册状态仅允许 0 / 1',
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

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'keyword' => $this->keyword(),
            'dept' => $this->input('dept'),
            'title' => $this->input('title'),
            'status' => $this->input('status'),
        ];
    }
}
