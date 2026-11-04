<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Enums\Ems\AgeUnit;
use App\Enums\Ems\Gender;
use App\Enums\Ems\PatientSource;
use App\Enums\Ems\PatientType;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 现场登记建档参数（接口文档 01 §4.4.2）。
 *
 * 只写患者主档基础信息；patientType=TEMP 时 name 可空（服务端落“无名氏+编号”），
 * tempNo 由 4.4.16 预取后回传，被占用时服务端重新生成。
 */
class SceneRegistrationRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:64'],
            'tempNo' => ['nullable', 'string', 'max:32'],
            'patientType' => ['nullable', PatientType::rule()],
            'gender' => ['nullable', Gender::rule()],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'ageUnit' => ['nullable', AgeUnit::rule()],
            'phone' => ['nullable', 'string', 'max:20'],
            'idCardNo' => ['nullable', 'string', 'max:128'],
            'address' => ['nullable', 'string', 'max:255'],
            'contactName' => ['nullable', 'string', 'max:64'],
            'contactPhone' => ['nullable', 'string', 'max:20'],
            'source' => ['nullable', PatientSource::rule()],
            'eventId' => [
                'nullable',
                new Id('急救事件 ID 格式不正确'),
                Rule::exists('ems_event', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.max' => '姓名最多 64 个字符',
            'gender.enum' => '性别取值不合法',
            'age.integer' => '年龄必须为整数',
            'age.max' => '年龄不能超过 150',
            'ageUnit.enum' => '年龄单位取值不合法',
            'source.enum' => '患者来源取值不合法',
            'eventId.exists' => '绑定的急救事件不存在',
        ];
    }
}
