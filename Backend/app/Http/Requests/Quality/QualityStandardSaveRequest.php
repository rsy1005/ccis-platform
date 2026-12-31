<?php

namespace App\Http\Requests\Quality;

use App\Http\Requests\BaseRequest;

/**
 * 质控标准新增 / 编辑（POST、PUT /api/v1/quality/standards，接口文档 06 4.2.2 / 4.2.3）。
 */
class QualityStandardSaveRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z][A-Z0-9_]+$/'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
            'content' => ['required', 'string', 'min:2', 'max:2000'],
            'basis' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => '标准编码不能为空',
            'code.regex' => '标准编码须为大写字母开头，可含数字与下划线',
            'code.max' => '标准编码最长 32 位',
            'name.required' => '标准名称不能为空',
            'name.min' => '标准名称至少 2 个字',
            'name.max' => '标准名称最长 100 字',
            'content.required' => '标准内容不能为空',
            'content.max' => '标准内容最长 2000 字',
            'basis.max' => '依据文件最长 200 字',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'code' => (string) $this->input('code'),
            'name' => (string) $this->input('name'),
            'category' => $this->filled('category') ? (string) $this->input('category') : null,
            'content' => (string) $this->input('content'),
            'basis' => $this->filled('basis') ? (string) $this->input('basis') : null,
            'sort' => (int) $this->input('sort', 0),
        ];
    }
}
