<?php

namespace App\Http\Requests\Bed;

use App\Http\Requests\BaseRequest;

/**
 * 床位总览统计查询参数（接口文档 4.3.1）。
 *
 * 两个过滤条件均可选；都不传时统计全部有效床位。
 */
class BedStatsRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'hospitalId' => ['nullable', 'string', 'max:191'],
            'orgId' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function messages(): array
    {
        return [
            'hospitalId.string' => '医院ID格式不正确',
            'hospitalId.max' => '医院ID长度不能超过191个字符',
            'orgId.string' => '机构ID格式不正确',
            'orgId.max' => '机构ID长度不能超过191个字符',
        ];
    }
}
