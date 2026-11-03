<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 修改会诊单（接口文档 4.3.4）。
 *
 * 字段白名单：目标机构 / 目标科室 / 指定医生 / 标题 / 备注；
 * version 必填（乐观锁），冲突由 Service 判定并返回 409。
 *
 * 目标机构字段名两个都收：4.3.4 文档写 targetHospitalId，
 * 4.3.2 发起接口与响应字段用 targetOrgId，这里以 targetHospitalId 优先。
 */
class ConsultationUpdateRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'targetHospitalId' => ['nullable', new Id],
            'targetOrgId' => ['nullable', new Id],
            'targetDeptId' => ['nullable', new Id],
            'targetDoctorId' => ['nullable', new Id],
            'title' => ['nullable', 'string', 'max:200'],
            'remark' => ['nullable', 'string', 'max:1000'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => '会诊标题最多 200 个字符',
            'remark.max' => '备注最多 1000 个字符',
            'version.required' => '乐观锁版本号不能为空',
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }

    /**
     * 传给 Service 的入参（snake_case 列名口径）。
     *
     * @return array<string, mixed>
     */
    public function updateData(): array
    {
        $validated = $this->validatedSnake();

        $validated['target_org_id'] = $validated['target_hospital_id'] ?? $validated['target_org_id'] ?? null;

        unset($validated['target_hospital_id']);

        return $validated;
    }
}
