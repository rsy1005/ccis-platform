<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 处理会诊转交（接口文档 4.3.22 接受 / 4.3.23 拒绝）。
 *
 * handoverId 必填；version 必填（乐观锁）。
 * reason 只在拒绝时必填——用一个 Request 承载两个动作，由 Service 按动作判定。
 */
class ConsultationHandoverHandleRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'handoverId' => ['required', new Id],
            'reason' => ['nullable', 'string', 'max:200'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'handoverId.required' => '转交记录 ID 不能为空',
            'reason.max' => '原因最多 200 个字符',
            'version.required' => '乐观锁版本号不能为空',
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }

    /**
     * 转交记录 ID。
     */
    public function handoverId(): int
    {
        return (int) $this->validated('handoverId');
    }

    /**
     * 原因；未传返回 null（拒绝时必填，由 Service 判定）。
     */
    public function reason(): ?string
    {
        $value = $this->validated('reason');

        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * 乐观锁版本号。
     */
    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
