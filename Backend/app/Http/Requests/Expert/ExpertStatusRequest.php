<?php

namespace App\Http\Requests\Expert;

use App\Http\Requests\BaseRequest;

/**
 * 停用 / 恢复专家（PUT /api/v1/experts/{id}/status）。
 */
class ExpertStatusRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'integer', 'in:0,1'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => '在册状态不能为空',
            'status.in' => '在册状态仅允许 0 / 1',
        ];
    }
}
