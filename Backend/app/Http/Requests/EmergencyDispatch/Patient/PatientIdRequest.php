<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 患者路径 ID 请求（NEWS 最新/病历子记录/用药/护理/关联记录等只读接口共用）。
 */
class PatientIdRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'patientId' => ['required', new Id('患者 ID 格式不正确')],
        ];
    }

    public function messages(): array
    {
        return [
            'patientId.required' => '患者 ID 不能为空',
        ];
    }
}
