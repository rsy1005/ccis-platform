<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;

/**
 * 结束会诊（接口文档 4.3.7）。
 *
 * conclusion 为会诊意见快照（选填）；version 选填，传了才做乐观锁校验。
 */
class ConsultationFinishRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'conclusion' => ['nullable', 'string', 'max:2000'],
            'version' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'conclusion.max' => '会诊意见最多 2000 个字符',
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }

    /**
     * 会诊意见快照；未传返回 null。
     */
    public function conclusion(): ?string
    {
        $conclusion = $this->validated('conclusion');

        if ($conclusion === null) {
            return null;
        }

        $conclusion = trim($conclusion);

        return $conclusion === '' ? null : $conclusion;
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
