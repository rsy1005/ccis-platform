<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;

/**
 * 过程意见列表（接口文档 4.3.12）。
 *
 * 只做分页参数校验，不查询。
 */
class ConsultationOpinionListRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->paginationRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->paginationMessages();
    }
}
