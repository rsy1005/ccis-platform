<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 正式档案候选查询参数（接口文档 01 §4.4.18）。
 *
 * keyword / medicalRecordNo / visitNo / idCardNo 至少传一个（服务端校验返回 400）。
 */
class IdentityCandidateRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'patientId' => ['required', new Id('临时患者 ID 格式不正确')],
            'keyword' => ['nullable', 'string', 'max:64'],
            'medicalRecordNo' => ['nullable', 'string', 'max:64'],
            'visitNo' => ['nullable', 'string', 'max:64'],
            'idCardNo' => ['nullable', 'string', 'max:128'],
        ];
    }
}
