<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;

/**
 * 提交过程意见（接口文档 4.3.13）。
 *
 * content 与 voiceUrl 至少提交一项：只传文本、只传语音、两者都传均可。
 */
class ConsultationOpinionCreateRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'content' => ['nullable', 'string', 'max:2000', 'required_without:voiceUrl'],
            'voiceUrl' => ['nullable', 'string', 'max:500', 'url', 'required_without:content'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'content.required_without' => '意见内容与语音至少提交一项',
            'content.max' => '意见内容最多 2000 个字符',
            'voiceUrl.required_without' => '意见内容与语音至少提交一项',
            'voiceUrl.max' => '语音地址最多 500 个字符',
            'voiceUrl.url' => '语音地址格式不正确',
        ];
    }

    /**
     * 意见正文；空串归一为 null。
     */
    public function content(): ?string
    {
        $content = trim((string) $this->validated('content', ''));

        return $content === '' ? null : $content;
    }

    /**
     * 语音完整 URL；空串归一为 null。
     */
    public function voiceUrl(): ?string
    {
        $voiceUrl = trim((string) $this->validated('voiceUrl', ''));

        return $voiceUrl === '' ? null : $voiceUrl;
    }
}
