<?php

namespace App\Http\Requests\EmergencyDispatch\Event;

use App\Enums\Ems\RiskLevel;
use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

/**
 * 事件信息修改参数（PUT /api/v1/events/{id}）。
 *
 * 字段白名单：riskLevel / targetOrgId / chiefComplaint / sceneNote；
 * 事件号、创建人、创建时间、状态与患者临床字段不在白名单内。
 */
class UpdateEventRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // risk_level 在库中为 NOT NULL，传 null 视为非法而不是「清空」
            'riskLevel' => ['sometimes', RiskLevel::rule()],
            'targetOrgId' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('org_organization', 'id')->whereNull('deleted_at'),
            ],
            'chiefComplaint' => ['nullable', 'string', 'max:500'],
            'sceneNote' => ['nullable', 'string', 'max:1000'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'riskLevel.enum' => '风险等级取值不合法',
            'targetOrgId.exists' => '目标机构不存在',
            'chiefComplaint.max' => '主诉最多 500 个字符',
            'sceneNote.max' => '现场备注最多 1000 个字符',
            'version.required' => '乐观锁版本号不能为空',
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }
}
