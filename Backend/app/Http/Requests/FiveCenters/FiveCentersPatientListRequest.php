<?php

namespace App\Http\Requests\FiveCenters;

use App\Http\Requests\BaseRequest;
use App\Http\Requests\Concerns\ValidatesRouteId;
use App\Models\CtrCenter;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 获取中心患者列表请求（接口文档 02 §4.5.2）。
 */
class FiveCentersPatientListRequest extends BaseRequest
{
    use ValidatesRouteId;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge([
            'code' => ['required', Rule::in(CtrCenter::CENTER_CODES)],
            'bedNo' => ['nullable', 'string', 'max:32'],
            'keyword' => ['nullable', 'string', 'max:191'],
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'stage' => ['nullable', 'string', 'max:32'],
        ], $this->paginationRules());
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge([
            'code.required' => '中心编码不能为空',
            'code.in' => '中心编码取值不正确',
            'bedNo.string' => '床号格式不正确',
            'bedNo.max' => '床号长度不能超过32个字符',
            'keyword.string' => '关键字格式不正确',
            'keyword.max' => '关键字长度不能超过191个字符',
            'stage.string' => '患者阶段格式不正确',
            'stage.max' => '患者阶段长度不能超过32个字符',
        ], $this->paginationMessages());
    }
}