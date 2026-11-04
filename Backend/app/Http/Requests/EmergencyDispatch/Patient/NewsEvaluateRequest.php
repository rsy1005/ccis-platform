<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * NEWS 评分计算参数（接口文档 01 §4.4.10，内部接口）。
 */
class NewsEvaluateRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'patientId' => ['required', new Id('患者 ID 格式不正确')],
            'hr' => ['nullable', 'integer', 'min:0', 'max:300'],
            'rr' => ['nullable', 'integer', 'min:0', 'max:100'],
            'spo2' => ['nullable', 'integer', 'min:0', 'max:100'],
            'temp' => ['nullable', 'numeric', 'min:25', 'max:45'],
            'sbp' => ['nullable', 'integer', 'min:0', 'max:300'],
            'consciousness' => [
                'nullable',
                Rule::in(['ALERT', 'VOICE', 'PAIN', 'UNRESPONSIVE']),
            ],
            'oxygenTherapy' => ['nullable', 'boolean'],
            'source' => ['nullable', Rule::in(['SYSTEM', 'HIS'])],
        ];
    }
}
