<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 追加会诊参与人（接口文档 4.3.11）。
 *
 * 只允许手工补录参与方（role=3）：name 必填，userId/phone 选填。
 */
class ConsultationParticipantCreateRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'userId' => ['nullable', new Id('用户 ID 格式不正确')],
            'name' => ['required', 'string', 'max:64'],
            'phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '参与方姓名不能为空',
            'name.max' => '参与方姓名最多 64 个字符',
            'phone.max' => '邀请手机号最多 20 个字符',
        ];
    }

    /**
     * 主系统用户 ID；外部人员不传。
     */
    public function userId(): ?int
    {
        $userId = $this->validated('userId');

        return $userId === null ? null : (int) $userId;
    }

    /**
     * 参与方姓名（trim 后非空）。
     */
    public function name(): string
    {
        return trim((string) $this->validated('name'));
    }

    /**
     * 邀请手机号；空串归一为 null。
     */
    public function phone(): ?string
    {
        $phone = trim((string) $this->validated('phone', ''));

        return $phone === '' ? null : $phone;
    }
}
