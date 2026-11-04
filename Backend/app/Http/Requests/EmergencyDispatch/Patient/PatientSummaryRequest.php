<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 患者统一情况摘要参数（接口文档 01 §4.4.17）。
 */
class PatientSummaryRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'patientId' => ['required', new Id('患者 ID 格式不正确')],
            'eventId' => ['nullable', new Id('急救事件 ID 格式不正确')],
            'windowHours' => ['nullable', 'integer', 'min:1', 'max:168'],
        ];
    }

    public function messages(): array
    {
        return [
            'windowHours.integer' => '体征趋势回溯小时数必须为整数',
            'windowHours.max' => '体征趋势回溯小时数最大 168',
        ];
    }
}
