<?php

namespace App\Http\Requests\DepartmentMonitor;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;
use Carbon\Carbon;
use Closure;
use Illuminate\Validation\Rule;

/**
 * 分类预警统计查询参数（接口文档 02 §4.2.2）。
 */
class DepartmentMonitorAlertCategoriesRequest extends BaseRequest
{
    /**
     * 统计周期枚举码大小写不敏感：前端传 7D 也归一到 7d。
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('period'))) {
            $this->merge(['period' => strtolower($this->input('period'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', 'string', 'in:7d,30d,custom'],
            'startDate' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::requiredIf(fn () => $this->input('period') === 'custom'),
            ],
            'endDate' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::requiredIf(fn () => $this->input('period') === 'custom'),
                Rule::when($this->filled('startDate'), ['after_or_equal:startDate']),
                $this->maxSpanRule(),
            ],
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'deptId' => ['nullable', new Id('科室 ID 格式不正确')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period.in' => '统计周期只支持 7d / 30d / custom',
            'startDate.date_format' => '开始日期格式为 YYYY-MM-DD',
            'startDate.required' => '自定义周期必须传开始日期',
            'endDate.date_format' => '结束日期格式为 YYYY-MM-DD',
            'endDate.required' => '自定义周期必须传结束日期',
            'endDate.after_or_equal' => '结束日期不能早于开始日期',
        ];
    }

    /**
     * 自定义周期跨度上限 366 天（防止一次拉取多年数据拖垮聚合查询）。
     */
    private function maxSpanRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || ! $this->filled('startDate')) {
                return;
            }

            try {
                $span = abs(Carbon::parse((string) $this->input('startDate'))->diffInDays(Carbon::parse((string) $value)));
            } catch (\Throwable) {
                return;
            }

            if ($span > 366) {
                $fail('统计跨度不能超过 366 天');
            }
        };
    }
}