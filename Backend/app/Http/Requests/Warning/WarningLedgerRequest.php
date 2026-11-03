<?php

namespace App\Http\Requests\Warning;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 预警处置台账查询参数（接口文档 02 §4.1.2）。
 */
class WarningLedgerRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['category', 'severity', 'status'] as $key) {
            $value = $this->input($key);
            if (is_string($value)) {
                $this->merge([$key => strtoupper($value)]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'category' => ['nullable', WarningCategory::rule()],
            'status' => ['nullable', WarningStatus::rule()],
            'severity' => ['nullable', WarningSeverity::rule()],
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'deptId' => ['nullable', new Id('科室 ID 格式不正确')],
            'handlerId' => ['nullable', new Id('处置人 ID 格式不正确')],
            'keyword' => ['nullable', 'string', 'max:64'],
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:startDate'],
            'sortBy' => ['nullable', 'string', 'max:32'],
            'sortOrder' => ['nullable', 'string', 'max:8'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'category' => '预警分类不正确',
            'status' => '预警状态不正确',
            'severity' => '严重程度不正确',
            'keyword.max' => '关键字最长 64 个字符',
            'startDate.date_format' => '开始日期格式为 YYYY-MM-DD',
            'endDate.date_format' => '结束日期格式为 YYYY-MM-DD',
            'endDate.after_or_equal' => '结束日期不能早于开始日期',
        ]);
    }
}
