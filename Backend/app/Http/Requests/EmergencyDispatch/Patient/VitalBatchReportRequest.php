<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 体征批量写入参数（接口文档 01 §4.4.9，内部接口）。
 */
class VitalBatchReportRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.patientId' => ['required', new Id('患者 ID 格式不正确')],
            'items.*.measuredAt' => ['required', 'date_format:Y-m-d H:i:s'],
            'items.*.hr' => ['nullable', 'integer', 'min:0', 'max:300'],
            'items.*.rr' => ['nullable', 'integer', 'min:0', 'max:100'],
            'items.*.spo2' => ['nullable', 'integer', 'min:0', 'max:100'],
            'items.*.temp' => ['nullable', 'numeric', 'min:25', 'max:45'],
            'items.*.sbp' => ['nullable', 'integer', 'min:0', 'max:300'],
            'items.*.dbp' => ['nullable', 'integer', 'min:0', 'max:200'],
            'items.*.consciousness' => [
                'nullable',
                Rule::in(['ALERT', 'VOICE', 'PAIN', 'UNRESPONSIVE']),
            ],
            'items.*.oxygenTherapy' => ['nullable', 'boolean'],
            'items.*.source' => ['nullable', 'string', 'max:32'],
            'items.*.sourceSystem' => ['nullable', 'string', 'max:64'],
            'items.*.sourceId' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => '体征点数组不能为空',
            'items.max' => '单次最多写入 200 个体征点',
            'items.*.patientId.required' => '体征点缺少患者 ID',
            'items.*.measuredAt.required' => '体征点缺少测量时间',
            'items.*.measuredAt.date_format' => '测量时间格式必须为 YYYY-MM-DD HH:MM:SS',
        ];
    }
}
