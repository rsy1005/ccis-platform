<?php

namespace App\Http\Requests\Quality;

use App\Http\Requests\BaseRequest;

/**
 * 质控问题整改处理（PUT /api/v1/quality/issues/{id}/process，接口文档 06 4.1.4）。
 *
 * 处理意见必填（RESOLVED 时要求说明整改情况）。
 */
class QualityIssueProcessRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'remark' => ['required', 'string', 'min:2', 'max:1000'],
            'handler' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'remark.required' => '整改处理意见不能为空',
            'remark.min' => '整改处理意见至少 2 个字',
            'remark.max' => '整改处理意见最长 1000 字',
            'handler.max' => '整改责任人最长 64 字',
        ];
    }
}
