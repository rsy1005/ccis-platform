<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;

/**
 * 开始会诊（接口文档 4.3.6）。
 *
 * 文档参数表只列路径 id，version 可选：
 * 传了则做乐观锁校验（冲突 409），不传则直接按当前状态推进。
 */
class ConsultationStartRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }

    /**
     * 乐观锁版本号：未传返回 null。
     */
    public function version(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }
}
