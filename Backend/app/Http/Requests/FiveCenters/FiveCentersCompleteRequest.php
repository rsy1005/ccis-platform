<?php

namespace App\Http\Requests\FiveCenters;

use App\Http\Requests\BaseRequest;

/**
 * 接收会诊完成处理参数（接口文档 02 §4.5.5）。
 */
class FiveCentersCompleteRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:500'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => '处理意见必填',
            'note.max' => '处理意见最长 500 个字符',
            'version.required' => 'version 版本号必填',
            'version.integer' => 'version 必须为整数',
        ];
    }
}
