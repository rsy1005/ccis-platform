<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 获取入会链接（接口文档 4.3.9）。
 *
 * userId 选填：缺省为当前登录用户；仅房主可指定他人。
 */
class ConsultationJoinLinkRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'userId' => ['nullable', new Id('用户 ID 格式不正确')],
        ];
    }

    /**
     * 目标人员 ID；未传返回 null（取当前登录用户）。
     */
    public function userId(): ?int
    {
        $userId = $this->validated('userId');

        return $userId === null ? null : (int) $userId;
    }
}
