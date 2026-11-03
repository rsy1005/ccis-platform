<?php

namespace App\Http\Requests\EmergencyDispatch\ExternalCase;

use App\Http\Requests\BaseRequest;

/**
 * 120 推送病例查询参数（GET /api/v1/dispatch/external-cases）。
 *
 * extTaskNo 与 patientId 二选一。
 */
class ExternalCaseRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'extTaskNo' => ['nullable', 'string', 'max:64', 'required_without:patientId'],
            'patientId' => ['nullable', 'integer', 'min:1', 'required_without:extTaskNo'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'extTaskNo.required_without' => 'extTaskNo 与 patientId 至少传一个',
            'patientId.required_without' => 'extTaskNo 与 patientId 至少传一个',
            'extTaskNo.string' => '120 任务号必须为字符串',
            'patientId.integer' => '患者主键必须为整数',
        ];
    }
}
