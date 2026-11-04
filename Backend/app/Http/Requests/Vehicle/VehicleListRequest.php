<?php

namespace App\Http\Requests\Vehicle;

use App\Enums\AmbulanceStatus;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 车辆台账列表查询参数（接口文档 01 §4.5.1）。
 */
class VehicleListRequest extends BaseRequest
{
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'status' => ['nullable', AmbulanceStatus::rule()],
            'online' => ['nullable', 'boolean'],
            'keyword' => ['nullable', 'string', 'max:64'],
        ]);
    }

    public function messages(): array
    {
        return $this->paginationMessages();
    }
}
