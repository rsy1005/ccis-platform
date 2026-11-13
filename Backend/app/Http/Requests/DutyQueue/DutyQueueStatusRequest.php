<?php

namespace App\Http\Requests\DutyQueue;

use App\Http\Requests\BaseRequest;

/**
 * 启用 / 停用值班队列（接口文档 4.3.27）。
 */
class DutyQueueStatusRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'enabled.required' => '启用状态不能为空',
            'enabled.boolean' => '启用状态必须为布尔值',
        ];
    }

    /**
     * 目标启用状态。
     */
    public function enabled(): bool
    {
        return (bool) $this->validated('enabled');
    }
}
