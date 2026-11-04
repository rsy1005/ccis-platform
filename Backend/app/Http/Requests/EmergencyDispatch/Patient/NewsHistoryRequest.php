<?php

namespace App\Http\Requests\EmergencyDispatch\Patient;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Rules\Id;

/**
 * NEWS 评分历史查询参数（接口文档 01 §4.4.12）。
 */
class NewsHistoryRequest extends BaseRequest
{
    use ValidatesRouteId;

    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'patientId' => ['required', new Id('患者 ID 格式不正确')],
            'startTime' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'endTime' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'startTime.date_format' => '评分时间起点格式必须为 YYYY-MM-DD HH:MM:SS',
            'endTime.date_format' => '评分时间终点格式必须为 YYYY-MM-DD HH:MM:SS',
        ]);
    }
}
