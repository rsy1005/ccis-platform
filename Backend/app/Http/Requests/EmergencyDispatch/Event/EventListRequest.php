<?php

namespace App\Http\Requests\EmergencyDispatch\Event;

use App\Enums\Ems\EventStatus;
use App\Enums\Ems\RiskLevel;
use App\Http\Requests\BaseRequest;

/**
 * 急救事件列表查询参数（GET /api/v1/events）。
 */
class EventListRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'riskLevel' => ['nullable', RiskLevel::rule()],
            'status' => ['nullable', EventStatus::rule()],
            'targetOrgId' => ['nullable', 'integer', 'min:1'],
            'taskNo' => ['nullable', 'string', 'max:64'],
            'keyword' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'riskLevel.enum' => '风险等级取值不合法',
            'status.enum' => '事件状态取值不合法',
            'targetOrgId.integer' => '目标机构 ID 必须为整数',
            'keyword.string' => '主诉关键字必须为字符串',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'riskLevel' => $this->input('riskLevel'),
            'status' => $this->input('status'),
            'targetOrgId' => $this->input('targetOrgId'),
            'taskNo' => $this->filled('taskNo') ? trim((string) $this->input('taskNo')) : null,
            'keyword' => $this->keyword(),
        ];
    }
}
