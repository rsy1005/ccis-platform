<?php

namespace App\Http\Requests\EmergencyDispatch\Event;

use App\Enums\Ems\EventAction;
use App\Http\Requests\BaseRequest;

/**
 * 事件状态推进参数（POST /api/v1/events/{id}/status）。
 *
 * 只接受动作码，不接受任意 status。
 */
class EventStatusRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', EventAction::rule()],
            'version' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => '推进动作不能为空',
            'action.enum' => '推进动作取值不合法',
            'version.integer' => '乐观锁版本号必须为整数',
        ];
    }

    /**
     * 校验通过后的动作枚举（类型转换收口在 Request，Controller 保持纯透传）。
     */
    public function action(): EventAction
    {
        return EventAction::from($this->validated('action'));
    }

    /**
     * 乐观锁版本号：未传返回 null，传了固定转 int。
     */
    public function version(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }
}
