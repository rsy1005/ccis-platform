<?php

namespace App\Http\Requests\FiveCenters;

use App\Http\Requests\BaseRequest;

/**
 * 接收会诊接单参数（接口文档 02 §4.5.4）。
 */
class FiveCentersAcceptRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.required' => 'version 版本号必填',
            'version.integer' => 'version 必须为整数',
        ];
    }
}
