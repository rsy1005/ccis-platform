<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 病历子记录查询参数（接口文档 01 §4.4.13）。
 */
class ClinicalRecordListRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'patientId' => ['required', new Id('患者 ID 格式不正确')],
            'recordType' => [
                'nullable',
                Rule::in([
                    'PREHOSPITAL_FORM', 'NURSING', 'POSITION', 'MEDICATION',
                    'TRANSFUSION', 'EXAM', 'TREATMENT', 'CATHETER', 'ASSIST', 'OTHER',
                ]),
            ],
            'reviewStatus' => ['nullable', Rule::in(['PENDING', 'REVIEWED'])],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'recordType.in' => '记录类型取值不合法',
            'reviewStatus.in' => '复核状态取值不合法',
        ]);
    }
}
