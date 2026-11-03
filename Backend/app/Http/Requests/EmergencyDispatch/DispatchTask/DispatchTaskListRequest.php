<?php

namespace App\Http\Requests\EmergencyDispatch\DispatchTask;

use App\Enums\Ems\DispatchTaskStatus;
use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

/**
 * 120 待派车任务列表参数（GET /api/v1/dispatch/tasks）。
 */
class DispatchTaskListRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'source' => ['nullable', Rule::in(['EXT_120', 'MANUAL'])],
            'status' => ['nullable', DispatchTaskStatus::rule()],
            'orgId' => ['nullable', 'integer', 'min:1'],
            'keyword' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'source.in' => '任务来源只能是 EXT_120 或 MANUAL',
            'status.enum' => '任务状态取值不合法',
            'orgId.integer' => '机构 ID 必须为整数',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'source' => $this->input('source'),
            'status' => $this->input('status'),
            'orgId' => $this->input('orgId'),
            'keyword' => $this->keyword(),
        ];
    }
}
