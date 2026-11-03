<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 院前病历详情路径参数（接口文档 01 §4.4.7）。
 */
class PrehospitalRecordIdRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'id' => ['required', new Id('病历 ID 格式不正确')],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => '病历 ID 不能为空',
        ];
    }
}
