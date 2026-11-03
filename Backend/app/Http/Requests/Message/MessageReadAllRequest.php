<?php

namespace App\Http\Requests\Message;

use App\Enums\MessageCategory;
use App\Http\Requests\BaseRequest;

/**
 * 消息全部已读参数（接口文档 02 §4.1.8）。
 */
class MessageReadAllRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('category'))) {
            $this->merge(['category' => strtoupper($this->input('category'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['nullable', MessageCategory::rule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category' => '消息分类不正确',
        ];
    }
}
