<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Enums\Ems\Gender;
use App\Http\Requests\BaseRequest;

/**
 * 120 患者推送登记参数（接口文档 01 §4.4.5）。
 *
 * sourceId 为幂等键：重复推送返回已有结果。
 */
class Push120RegistrationRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'sourceId' => ['required', 'string', 'max:64'],
            'extTaskNo' => ['nullable', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:64'],
            'gender' => ['nullable', Gender::rule()],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'sourceId.required' => '120 来源记录号不能为空',
            'gender.enum' => '性别取值不合法',
            'age.integer' => '年龄必须为整数',
        ];
    }
}
