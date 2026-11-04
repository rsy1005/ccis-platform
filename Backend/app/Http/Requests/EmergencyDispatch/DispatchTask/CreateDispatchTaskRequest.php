<?php

namespace App\Http\Requests\EmergencyDispatch\DispatchTask;

use App\Http\Requests\BaseRequest;
use App\Enums\Ems\RiskLevel;
use Illuminate\Validation\Rule;

/**
 * 调度任务创建参数（POST /api/v1/dispatch/tasks，接口文档 06 §4.2.2）。
 *
 * 不传 eventId 时由本接口自动建事件，因此 120 任务号、主诉、接车地址、
 * 事发时间为条件必填；传 eventId 时这些字段忽略，以已有事件为准。
 */
class CreateDispatchTaskRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source' => ['nullable', Rule::in(['EXT_120', 'MANUAL'])],
            'ambulanceId' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('ems_ambulance', 'id')->whereNull('deleted_at'),
            ],
            'eventId' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('ems_event', 'id')->whereNull('deleted_at'),
            ],
            'extTaskNo' => ['required_without:eventId', 'nullable', 'string', 'max:64'],
            'chiefComplaint' => ['required_without:eventId', 'nullable', 'string', 'max:500'],
            'address' => ['required_without:eventId', 'nullable', 'string', 'max:255'],
            'occurredAt' => ['required_without:eventId', 'nullable', 'date_format:Y-m-d H:i:s'],
            'targetOrgId' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('org_organization', 'id')->whereNull('deleted_at'),
            ],
            'riskLevel' => ['nullable', Rule::in(RiskLevel::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source.in' => '任务来源只能是 EXT_120 或 MANUAL',
            'ambulanceId.required' => '指派救护车不能为空',
            'ambulanceId.exists' => '指派救护车不存在',
            'eventId.exists' => '关联急救事件不存在',
            'extTaskNo.required_without' => '自动创建事件时，120 任务号不能为空',
            'chiefComplaint.required_without' => '自动创建事件时，主诉不能为空',
            'address.required_without' => '自动创建事件时，接车地址不能为空',
            'occurredAt.required_without' => '自动创建事件时，事发时间不能为空',
            'occurredAt.date_format' => '事发时间格式应为 YYYY-MM-DD HH:MM:SS',
            'targetOrgId.exists' => '送往医院不存在',
            'riskLevel.in' => '事件等级只能是 HIGH、MEDIUM 或 LOW',
        ];
    }
}
