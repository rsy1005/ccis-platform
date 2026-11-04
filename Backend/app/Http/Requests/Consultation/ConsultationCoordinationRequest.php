<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;

/**
 * 请求协调（接口文档 4.3.25）。
 *
 * reason 选填；channel 选填，支持 SITE / SMS 多值（逗号分隔）。
 */
class ConsultationCoordinationRequest extends BaseRequest
{
    /**
     * 允许的通知渠道。
     */
    private const CHANNELS = ['SITE', 'SMS'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
            'channel' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.max' => '协调说明最多 500 个字符',
            'channel.max' => '通知渠道最多 32 个字符',
        ];
    }

    /**
     * 协调说明；未传返回 null。
     */
    public function reason(): ?string
    {
        $reason = $this->validated('reason');

        if ($reason === null) {
            return null;
        }

        $reason = trim($reason);

        return $reason === '' ? null : $reason;
    }

    /**
     * 通知渠道数组；未传默认 ['SITE']，非法值剔除。
     *
     * @return array<int, string>
     */
    public function channels(): array
    {
        $channel = $this->validated('channel');

        if ($channel === null || trim($channel) === '') {
            return ['SITE'];
        }

        $channels = array_filter(array_map(
            fn (string $item) => strtoupper(trim($item)),
            explode(',', $channel)
        ));

        $valid = array_values(array_intersect($channels, self::CHANNELS));

        return $valid === [] ? ['SITE'] : $valid;
    }
}
