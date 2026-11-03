<?php

namespace App\Http\Requests\Org;

use App\Enums\Org\DepartmentStatus;
use App\Http\Requests\BaseRequest;

/**
 * 启用/停用科室（PUT /api/v1/departments/{id}/status，接口文档 06 §4.13.2）。
 */
class DepartmentStatusRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:' . implode(',', DepartmentStatus::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => '目标状态（status）不能为空',
            'status.in' => '目标状态只接受 ENABLED / DISABLED',
        ];
    }
}
