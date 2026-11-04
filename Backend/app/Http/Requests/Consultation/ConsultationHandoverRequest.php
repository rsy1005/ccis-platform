<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 发起会诊转交（接口文档 4.3.21）。
 *
 * targetDoctorId 与 targetQueueId 二选一；reason 必填；version 必填（乐观锁）。
 */
class ConsultationHandoverRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'targetDoctorId' => ['nullable', new Id],
            'targetQueueId' => ['nullable', new Id],
            'reason' => ['required', 'string', 'max:200'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => '转交原因不能为空',
            'reason.max' => '转交原因最多 200 个字符',
            'version.required' => '乐观锁版本号不能为空',
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }

    /**
     * 接收医生 ID；未指定返回 null。
     */
    public function targetDoctorId(): ?int
    {
        $value = $this->validated('targetDoctorId');

        return $value === null ? null : (int) $value;
    }

    /**
     * 接收队列 ID；未指定返回 null。
     */
    public function targetQueueId(): ?int
    {
        $value = $this->validated('targetQueueId');

        return $value === null ? null : (int) $value;
    }

    /**
     * 转交原因。
     */
    public function reason(): string
    {
        return trim((string) $this->validated('reason'));
    }

    /**
     * 乐观锁版本号。
     */
    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
