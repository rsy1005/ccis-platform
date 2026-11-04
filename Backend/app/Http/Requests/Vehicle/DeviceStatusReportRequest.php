<?php

namespace App\Http\Requests\Vehicle;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 车载设备状态上报参数（接口文档 01 §4.5.7，内部接口）。
 */
class DeviceStatusReportRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'id' => ['required', new Id('车辆 ID 格式不正确')],
            'deviceCode' => ['required', 'string', 'max:64'],
            'online' => ['required', 'boolean'],
            'streamUrl' => ['nullable', 'string', 'max:512'],
        ];
    }
}
