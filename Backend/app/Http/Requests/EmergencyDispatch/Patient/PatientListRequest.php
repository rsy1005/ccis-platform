<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Enums\Ems\IdentityStatus;
use App\Enums\Ems\PatientSource;
use App\Enums\Ems\PatientType;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 患者列表查询参数（接口文档 01 §4.4.1）。
 */
class PatientListRequest extends BaseRequest
{
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'keyword' => ['nullable', 'string', 'max:64'],
            'identityStatus' => ['nullable', IdentityStatus::rule()],
            'patientType' => ['nullable', PatientType::rule()],
            'stage' => ['nullable', 'string', 'max:24'],
            'source' => ['nullable', PatientSource::rule()],
            'focus' => ['nullable', 'boolean'],
            'orgId' => ['nullable', new Id('建档机构 ID 格式不正确')],
            'deptId' => ['nullable', new Id('建档科室 ID 格式不正确')],
            'registrationStatus' => [
                'nullable',
                Rule::in(['DRAFT', 'SUBMITTED', 'CONFIRMED', 'CANCELLED']),
            ],
        ]);
    }

    public function messages(): array
    {
        return $this->paginationMessages();
    }
}
