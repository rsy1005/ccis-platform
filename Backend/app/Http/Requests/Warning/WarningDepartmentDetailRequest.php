<?php

namespace App\Http\Requests\Warning;

use App\Enums\WarningStatus;
use App\Http\Requests\BaseRequest;

/**
 * 单科室预警明细查询参数（接口文档 02 §4.2.2）。
 */
class WarningDepartmentDetailRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'status' => ['nullable', WarningStatus::rule()],
            'keyword' => ['nullable', 'string', 'max:64'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'status' => '预警状态不正确',
            'keyword.max' => '关键字最长 64 个字符',
        ]);
    }
}
