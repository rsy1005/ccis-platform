<?php

namespace App\Http\Requests\DepartmentMonitor;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 干预记录复评 / 归档动作参数（接口文档 02 §4.2.6 / §4.2.7）。
 *
 * 只做参数校验；乐观锁版本冲突与状态机校验在各自 Service 内完成。
 */
class DepartmentMonitorInterventionActionRequest extends BaseRequest
{
    public function validationData(): array
    {
        return array_merge($this->all(), [
            'id' => $this->route('id'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', new Id('干预记录 ID 格式不正确')],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.required' => '必须传版本号',
            'version.integer' => '版本号必须为整数',
            'version.min' => '版本号不能为负数',
        ];
    }
}