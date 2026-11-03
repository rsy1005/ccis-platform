<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 会诊接单/分派（接口文档 4.3.5）。
 *
 * doctorId 留空表示本人接单；传 doctorId 表示分派给指定医生。
 * version 必填（乐观锁），冲突返回 409。
 */
class ConsultationAcceptRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'doctorId' => ['nullable', new Id],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.required' => '乐观锁版本号不能为空',
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }

    /**
     * 分派目标医生 ID；未传表示本人接单。
     */
    public function doctorId(): ?int
    {
        $doctorId = $this->validated('doctorId');

        return $doctorId === null ? null : (int) $doctorId;
    }

    /**
     * 乐观锁版本号。
     */
    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
