<?php

namespace App\Http\Requests\Message;

use App\Enums\MessageCategory;
use App\Enums\MessageLevel;
use App\Http\Requests\BaseRequest;

/**
 * 消息列表查询参数（接口文档 02 §4.1.6）。
 */
class MessageListRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('category'))) {
            $this->merge(['category' => strtoupper($this->input('category'))]);
        }
        if (is_string($this->input('level'))) {
            $this->merge(['level' => strtoupper($this->input('level'))]);
        }

        $read = $this->input('read');
        if (is_string($read)) {
            $this->merge(['read' => filter_var($read, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'category' => ['nullable', MessageCategory::rule()],
            'level' => ['nullable', MessageLevel::rule()],
            'read' => ['nullable', 'boolean'],
            'keyword' => ['nullable', 'string', 'max:64'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'category' => '消息分类不正确',
            'level' => '消息级别不正确',
            'read.boolean' => 'read 必须为布尔值',
            'keyword.max' => '关键字最长 64 个字符',
        ]);
    }
}
