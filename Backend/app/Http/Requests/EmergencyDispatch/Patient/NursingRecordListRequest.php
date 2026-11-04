<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 护理记录列表查询参数（接口文档 01 §4.4.15）。
 */
class NursingRecordListRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'patientId' => ['required', new Id('患者 ID 格式不正确')],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
            'keyword' => ['nullable', 'string', 'max:64'],
            'nursingLevel' => ['nullable', Rule::in(['I', 'II', 'III', 'SPECIAL'])],
            'execStatus' => ['nullable', Rule::in(['PENDING', 'EXECUTED', 'STOPPED'])],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'startDate.date' => '护理开始日期格式不正确',
            'endDate.date' => '护理结束日期格式不正确',
            'nursingLevel.in' => '护理级别取值不合法',
            'execStatus.in' => '执行状态取值不合法',
        ]);
    }
}
