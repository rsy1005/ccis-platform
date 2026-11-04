<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 确认身份关联参数（接口文档 01 §4.4.19）。
 */
class IdentityLinkRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'patientId' => ['required', new Id('临时患者 ID 格式不正确')],
            'hipPatientId' => ['required', 'string', 'max:64'],
            'medicalRecordNo' => ['nullable', 'string', 'max:64'],
            'healthcareRecordNo' => ['nullable', 'string', 'max:64'],
            'confirmNote' => ['nullable', 'string', 'max:255'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'hipPatientId.required' => '正式患者平台 ID 不能为空',
            'version.required' => '乐观锁版本号不能为空',
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }
}
