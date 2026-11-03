<?php

namespace App\Http\Requests\Bed;

use App\Http\Requests\BaseRequest;

/**
 * 医院床位汇总查询参数（接口文档 4.3.2，少量数据不分页）。
 */
class BedHospitalQueryRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:191'],
            'orgId' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function messages(): array
    {
        return [
            'keyword.string' => '关键字格式不正确',
            'keyword.max' => '关键字长度不能超过191个字符',
            'orgId.string' => '机构ID格式不正确',
            'orgId.max' => '机构ID长度不能超过191个字符',
        ];
    }
}
