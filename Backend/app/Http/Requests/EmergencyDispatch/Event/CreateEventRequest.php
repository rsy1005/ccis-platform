<?php

namespace App\Http\Requests\EmergencyDispatch\Event;

use App\Enums\Ems\EventSource;
use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

/**
 * 接警建档参数（POST /api/v1/events）。
 */
class CreateEventRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source' => ['nullable', EventSource::rule()],
            'patientId' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('pat_patient', 'id')->whereNull('deleted_at'),
            ],
            'patientType' => ['nullable', Rule::in(['FORMAL', 'TEMP'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source.enum' => '事件来源取值不合法',
            'patientId.exists' => '绑定的患者不存在',
            'patientType.in' => '患者类型只能是 FORMAL 或 TEMP',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return [
            'source' => $this->input('source') ?: EventSource::MANUAL->value,
            'patientId' => $this->input('patientId'),
            'patientType' => $this->input('patientType'),
        ];
    }
}
