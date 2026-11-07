<?php

namespace App\Http\Requests\FiveCenters;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Models\CtrCenter;
use Illuminate\Validation\Rule;

/**
 * 获取中心概览请求（接口文档 02 §4.5.1）。
 */
class FiveCentersOverviewRequest extends BaseRequest
{
    use ValidatesRouteId;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', Rule::in(CtrCenter::CENTER_CODES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => '中心编码不能为空',
            'code.in' => '中心编码取值不正确',
        ];
    }
}