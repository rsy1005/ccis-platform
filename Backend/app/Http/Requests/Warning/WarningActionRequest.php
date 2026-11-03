<?php

namespace App\Http\Requests\Warning;

use App\Enums\WarningAction;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Illuminate\Validation\Rule;

/**
 * 预警处置动作参数（接口文档 02 §4.1.4）。
 *
 * 只做参数校验；状态机与版本冲突判定在 WarningActionService。
 */
class WarningActionRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return array_merge($this->all(), [
            'id' => $this->route('id'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', new Id('预警 ID 格式不正确')],
            'action' => ['required', WarningAction::rule()],
            'content' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn () => $this->input('action') === WarningAction::IGNORE->value),
            ],
            'attachmentUrls' => ['nullable', 'array', 'max:10'],
            'attachmentUrls.*' => ['required', 'url', 'max:500'],
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action' => '处置动作不正确',
            'content.required' => '忽略预警时必须填写原因',
            'content.max' => '处置说明最长 1000 个字符',
            'attachmentUrls.max' => '附件最多 10 个',
            'attachmentUrls.*.url' => '附件必须是合法的 URL',
            'attachmentUrls.*.max' => '附件 URL 最长 500 个字符',
            'version.required' => '必须传版本号',
            'version.integer' => '版本号必须为整数',
            'version.min' => '版本号不能为负数',
        ];
    }
}
