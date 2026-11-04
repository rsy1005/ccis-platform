<?php

namespace App\Http\Requests\Vehicle;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * 车辆轨迹查询回放参数（接口文档 01 §4.5.4）。
 *
 * 轨迹分页独立于标准分页（默认 500、上限 1000），故覆写 paginationData()。
 */
class VehicleTrackRequest extends BaseRequest
{
    use ValidatesRouteId;

    public const MAX_POINTS_PER_PAGE = 1000;

    public function rules(): array
    {
        return [
            'id' => ['required', new Id('车辆 ID 格式不正确')],
            'startTime' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'endTime' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'maxPoints' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_POINTS_PER_PAGE],
        ];
    }

    /**
     * @return array{pageNum: int, pageSize: int}
     */
    public function paginationData(): array
    {
        return [
            'pageNum' => max(1, (int) $this->input('pageNum', 1)),
            'pageSize' => min(
                self::MAX_POINTS_PER_PAGE,
                max(1, (int) $this->input('pageSize', 500))
            ),
        ];
    }
}
