<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Enums\Ems\AgeUnit;
use App\Enums\Ems\Gender;
use App\Enums\Ems\PatientSource;
use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

/**
 * 调度患者登记参数（POST /api/v1/patients）。
 *
 * 只写患者主档基础信息，不写症状、病史、体征与 NEWS。
 */
class CreatePatientRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'gender' => ['nullable', Gender::rule()],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'ageUnit' => ['nullable', AgeUnit::rule()],
            'phone' => ['nullable', 'string', 'max:20'],
            'idCardNo' => ['nullable', 'string', 'max:128'],
            'address' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', PatientSource::rule()],
            'eventId' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('ems_event', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '姓名或临时标识不能为空',
            'name.max' => '姓名最多 64 个字符',
            'gender.enum' => '性别取值不合法',
            'age.integer' => '年龄必须为整数',
            'age.max' => '年龄不能超过 150',
            'ageUnit.enum' => '年龄单位取值不合法',
            'source.enum' => '患者来源取值不合法',
            'eventId.exists' => '绑定的急救事件不存在',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return [
            'name' => trim((string) $this->input('name')),
            'gender' => $this->input('gender') ?: Gender::UNKNOWN->value,
            'age' => $this->input('age'),
            'ageUnit' => $this->input('ageUnit') ?: AgeUnit::YEAR->value,
            'phone' => $this->input('phone'),
            'idCardNo' => $this->input('idCardNo'),
            'address' => $this->input('address'),
            'source' => $this->input('source') ?: PatientSource::MANUAL->value,
            'eventId' => $this->input('eventId'),
        ];
    }
}
