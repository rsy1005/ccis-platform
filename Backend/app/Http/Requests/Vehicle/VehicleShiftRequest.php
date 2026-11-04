<?php

namespace App\Http\Requests\Vehicle;

use App\Enums\ShiftType;
use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 班组排班查询参数（接口文档 01 §4.5.3）。
 */
class VehicleShiftRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'id' => ['required', new Id('车辆 ID 格式不正确')],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'shiftType' => ['nullable', ShiftType::rule()],
        ];
    }
}
