<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 用药记录列表查询参数（接口文档 01 §4.4.14）。
 */
class MedicationRecordListRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'patientId' => ['required', new Id('患者 ID 格式不正确')],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
            'keyword' => ['nullable', 'string', 'max:64'],
            'route' => [
                'nullable',
                Rule::in(['ORAL', 'IV', 'IM', 'TOPICAL', 'INHALATION', 'OTHER']),
            ],
            'execStatus' => ['nullable', Rule::in(['PENDING', 'EXECUTED', 'STOPPED'])],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'startDate.date' => '用药开始日期格式不正确',
            'endDate.date' => '用药结束日期格式不正确',
            'route.in' => '给药途径取值不合法',
            'execStatus.in' => '执行状态取值不合法',
        ]);
    }
}
