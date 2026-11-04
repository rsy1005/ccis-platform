<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 可呼医生名录（接口文档 4.3.19）。
 *
 * 支持机构、科室、姓名关键字筛选与分页；轻量只读。
 */
class ConsultationDoctorListRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'deptId' => ['nullable', new Id('科室 ID 格式不正确')],
            'keyword' => ['nullable', 'string', 'max:64'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'keyword.max' => '关键字最多 64 个字符',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'org_id' => $this->validated('orgId'),
            'dept_id' => $this->validated('deptId'),
            'keyword' => $this->keyword(),
        ];
    }
}
