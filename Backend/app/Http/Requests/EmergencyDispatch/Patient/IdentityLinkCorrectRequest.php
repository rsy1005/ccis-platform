<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 更正关联参数（接口文档 01 §4.4.21）。
 */
class IdentityLinkCorrectRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'patientId' => ['required', new Id('临时患者 ID 格式不正确')],
            'linkId' => ['required', new Id('关联记录 ID 格式不正确')],
            'hipPatientId' => ['required', 'string', 'max:64'],
            'reason' => ['required', 'string', 'max:200'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'hipPatientId.required' => '正确的正式患者平台 ID 不能为空',
            'reason.required' => '更正原因不能为空',
            'reason.max' => '更正原因不能超过 200 字',
            'version.required' => '乐观锁版本号不能为空',
        ];
    }
}
