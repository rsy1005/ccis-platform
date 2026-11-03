<?php

namespace App\Http\Requests\Device;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 设备详情路径参数（接口文档 02 §4.4.2）。
 *
 * id 在路径上（/devices/{id}），纳入统一校验而不是在 Controller 里手写判断。
 */
class DeviceDetailRequest extends BaseRequest
{
    /**
     * 把路径参数并入待校验数据。
     *
     * @return array<string, mixed>
     */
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
            'id' => ['required', new Id('设备 ID 格式不正确')],
        ];
    }
}
