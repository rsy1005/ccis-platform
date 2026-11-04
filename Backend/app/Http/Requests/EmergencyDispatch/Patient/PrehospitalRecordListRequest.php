<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Enums\Ems\PatientType;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 院前病历列表查询参数（接口文档 01 §4.4.6）。
 */
class PrehospitalRecordListRequest extends BaseRequest
{
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'patientId' => ['nullable', new Id('患者 ID 格式不正确')],
            'eventId' => ['nullable', new Id('急救事件 ID 格式不正确')],
            'formProgress' => [
                'nullable',
                Rule::in(['DRAFT', 'IN_PROGRESS', 'SUBMITTED']),
            ],
            'submitStatus' => ['nullable', 'string', 'max:32'],
            'patientType' => ['nullable', PatientType::rule()],
        ]);
    }

    public function messages(): array
    {
        return $this->paginationMessages();
    }
}
