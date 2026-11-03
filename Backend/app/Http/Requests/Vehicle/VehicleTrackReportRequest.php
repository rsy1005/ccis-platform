<?php

namespace App\Http\Requests\Vehicle;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 车辆轨迹上报参数（接口文档 01 §4.5.5，内部接口）。
 */
class VehicleTrackReportRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return [
            'id' => ['required', new Id('车辆 ID 格式不正确')],
            'points' => ['required', 'array', 'min:1', 'max:500'],
            'points.*.locatedAt' => ['required', 'date_format:Y-m-d H:i:s'],
            'points.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'points.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'points.*.speed' => ['nullable', 'numeric', 'min:0'],
            'points.*.direction' => ['nullable', 'integer', 'between:0,359'],
            'points.*.accuracy' => ['nullable', 'numeric', 'min:0'],
            'points.*.source' => ['nullable', 'string', 'max:32'],
        ];
    }
}
