<?php

namespace App\Http\Requests\EmergencyDispatch\Event;

use App\Enums\Ems\RiskLevel;
use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

/**
 * 手动新增急救事件（POST /api/v1/events/manual，接口文档 06 §4.3.1）。
 *
 * 只报事件不派车：事故时间取请求值（120 推送任务的时间），callTime 保持为空。
 */
class CreateManualEventRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'extTaskNo' => ['required', 'string', 'max:64'],
            'riskLevel' => ['required', 'string', 'in:' . implode(',', RiskLevel::values())],
            'chiefComplaint' => ['required', 'string', 'max:500'],
            'address' => ['nullable', 'string', 'max:255'],
            'targetOrgId' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('org_organization', 'id')->whereNull('deleted_at'),
            ],
            'occurredAt' => ['required', 'date_format:Y-m-d H:i:s'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'extTaskNo.required' => '120 任务号不能为空',
            'extTaskNo.max' => '120 任务号长度不能超过 64',
            'riskLevel.required' => '风险等级不能为空',
            'riskLevel.in' => '风险等级只能是 HIGH / MEDIUM / LOW',
            'chiefComplaint.required' => '主诉不能为空',
            'chiefComplaint.max' => '主诉长度不能超过 500',
            'targetOrgId.exists' => '送往医院不存在',
            'occurredAt.required' => '事发时间不能为空',
            'occurredAt.date_format' => '事发时间格式应为 YYYY-MM-DD HH:MM:SS',
        ];
    }
}
