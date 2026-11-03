<?php

namespace App\Http\Requests\Consultation;

use App\Enums\Consultation\ConsultationSource;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 发起远程会诊（接口文档 4.3.2）。
 *
 * 除 source 外全部可选：患者允许临时身份、科室与医生都可以不指定。
 * 申请人三要素（applicant_id / applicant_org_id / applicant_dept_id）
 * 一律取当前登录用户，**不在本 Request 中出现**，避免前端伪造。
 */
class ConsultationCreateRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', Rule::enum(ConsultationSource::class)],
            'patientId' => ['nullable', new Id],
            'eventId' => ['nullable', new Id],
            'vehicleId' => ['nullable', new Id],
            'title' => ['nullable', 'string', 'max:200'],
            'targetOrgId' => ['nullable', new Id],
            'targetDeptId' => ['nullable', new Id],
            'targetDoctorId' => ['nullable', new Id],
            'remark' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source.required' => '会诊来源不能为空',
            'source.Illuminate\Validation\Rules\Enum' => '会诊来源取值非法',
            'title.max' => '会诊标题最多 200 个字符',
            'remark.max' => '备注最多 1000 个字符',
        ];
    }
}
