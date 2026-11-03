<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 证件 OCR 识别参数（接口文档 01 §4.4.4）。
 */
class OcrIdCardRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'imageUrl' => ['required', 'string', 'max:500', 'url'],
            'patientId' => ['nullable', new Id('患者 ID 格式不正确')],
        ];
    }

    public function messages(): array
    {
        return [
            'imageUrl.required' => '证件照片地址不能为空',
            'imageUrl.url' => '证件照片地址格式不正确',
        ];
    }
}
