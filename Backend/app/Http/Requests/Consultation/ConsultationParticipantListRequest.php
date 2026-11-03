<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;

/**
 * 会诊参与人列表（接口文档 4.3.10）。
 *
 * 只做分页参数校验，不查询。
 */
class ConsultationParticipantListRequest extends BaseRequest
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
