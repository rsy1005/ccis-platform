<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 体征时序查询参数（接口文档 01 §4.4.8）。
 *
 * 分页默认 200、最大 500（与通用分页不同，单独覆盖）。
 */
class PatientVitalsRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'patientId' => ['required', new Id('患者 ID 格式不正确')],
            'vitalType' => ['nullable', Rule::in(['HR', 'RR', 'SPO2', 'TEMP', 'NIBP'])],
            'recordId' => ['nullable', new Id('病历 ID 格式不正确')],
            'startTime' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'endTime' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'interval' => ['nullable', Rule::in(['1m', '5m', '15m', '30m', '1h'])],
            'maxPoints' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'vitalType.in' => '体征类型取值不合法',
            'startTime.date_format' => '时间窗起点格式必须为 YYYY-MM-DD HH:MM:SS',
            'endTime.date_format' => '时间窗终点格式必须为 YYYY-MM-DD HH:MM:SS',
            'interval.in' => '降采样间隔取值不合法',
            'pageSize.max' => 'pageSize 最大 500',
        ];
    }

    /**
     * 体征分页：默认 200、最大 500。
     *
     * @return array{pageNum: int, pageSize: int}
     */
    public function vitalPagination(): array
    {
        return [
            'pageNum' => max(1, (int) $this->input('pageNum', 1)),
            'pageSize' => min(500, max(1, (int) $this->input('pageSize', 200))),
        ];
    }
}
