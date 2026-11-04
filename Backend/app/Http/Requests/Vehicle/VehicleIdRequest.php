<?php

namespace App\Http\Requests\Vehicle;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 仅含路径车辆 ID 的请求（车辆详情、车载设备查询共用）。
 */
class VehicleIdRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'id' => ['required', new Id('车辆 ID 格式不正确')],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => '车辆 ID 不能为空',
        ];
    }
}
