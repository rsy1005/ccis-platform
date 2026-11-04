<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;

/**
 * 临时编号预取参数（接口文档 01 §4.4.16）。
 */
class TempNoRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'clientRequestId' => ['nullable', 'string', 'max:64'],
        ];
    }
}
