<?php

namespace App\Http\Requests\Consultation;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

/**
 * 会诊队列统计（接口文档 4.3.18）。
 *
 * scope=ALL 全部（默认） / MINE 只看当前登录用户承接的会诊。
 */
class ConsultationStatsRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'scope' => ['nullable', Rule::in(['ALL', 'MINE'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scope.in' => 'scope 仅支持 ALL / MINE',
        ];
    }

    /**
     * 统计口径，缺省 ALL。
     */
    public function scope(): string
    {
        return (string) ($this->validated('scope') ?: 'ALL');
    }
}
