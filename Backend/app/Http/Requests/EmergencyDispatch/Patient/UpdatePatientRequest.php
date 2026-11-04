<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Enums\Ems\AgeUnit;
use App\Enums\Ems\Gender;
use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 患者信息修改参数（接口文档 01 §4.4.3）。
 *
 * 字段白名单：仅主档基础信息；不允许修改临床字段。
 * 临时患者关联正式档案后身份字段转只读（服务端校验）。
 */
class UpdatePatientRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'id' => ['required', new Id('患者 ID 格式不正确')],
            'name' => ['nullable', 'string', 'max:64'],
            'gender' => ['nullable', Gender::rule()],
            'birthDate' => ['nullable', 'date'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'ageUnit' => ['nullable', AgeUnit::rule()],
            'phone' => ['nullable', 'string', 'max:20'],
            'idCardNo' => ['nullable', 'string', 'max:128'],
            'address' => ['nullable', 'string', 'max:255'],
            'contactName' => ['nullable', 'string', 'max:64'],
            'contactPhone' => ['nullable', 'string', 'max:20'],
            'focus' => ['nullable', 'boolean'],
            'remark' => ['nullable', 'string', 'max:500'],
            'version' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.max' => '姓名最多 64 个字符',
            'gender.enum' => '性别取值不合法',
            'birthDate.date' => '出生日期格式不正确',
            'age.integer' => '年龄必须为整数',
            'age.max' => '年龄不能超过 150',
            'ageUnit.enum' => '年龄单位取值不合法',
        ];
    }
}
