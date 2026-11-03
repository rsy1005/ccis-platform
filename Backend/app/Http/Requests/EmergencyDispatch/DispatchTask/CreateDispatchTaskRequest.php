<?php

namespace App\Http\Requests\EmergencyDispatch\DispatchTask;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

/**
 * 调度任务创建参数（POST /api/v1/dispatch/tasks）。
 *
 * 手工兜底入口：source 最终固定 MANUAL；120 来源任务由同步任务写入。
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
            'eventId' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('ems_event', 'id')->whereNull('deleted_at'),
            ],
            'ambulanceId' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('ems_ambulance', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source.in' => '任务来源只能是 EXT_120 或 MANUAL',
            'eventId.required' => '关联急救事件不能为空',
            'eventId.exists' => '关联急救事件不存在',
            'ambulanceId.required' => '指派救护车不能为空',
            'ambulanceId.exists' => '指派救护车不存在',
        ];
    }
}
