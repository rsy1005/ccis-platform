<?php

namespace App\Http\Requests\Quality;

use App\Http\Requests\BaseRequest;

/**
 * 登记质控问题（POST /api/v1/quality/issues，接口文档 06 4.1.2）。
 *
 * 标题 2-50 字必填；deadline 不得早于今天。
 */
class QualityIssueCreateRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'dept' => ['nullable', 'string', 'max:100'],
            'handler' => ['nullable', 'string', 'max:64'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => '问题标题不能为空',
            'title.min' => '问题标题至少 2 个字',
            'title.max' => '问题标题最长 50 字',
            'description.max' => '问题描述最长 1000 字',
            'handler.max' => '整改责任人最长 64 字',
            'deadline.after_or_equal' => '整改截止日期不能早于今天',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'title' => (string) $this->input('title'),
            'description' => $this->filled('description') ? (string) $this->input('description') : null,
            'dept' => $this->filled('dept') ? (string) $this->input('dept') : null,
            'handler' => $this->filled('handler') ? (string) $this->input('handler') : null,
            'deadline' => $this->filled('deadline') ? (string) $this->input('deadline') : null,
        ];
    }
}
