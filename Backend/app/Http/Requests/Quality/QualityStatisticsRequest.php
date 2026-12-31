<?php

namespace App\Http\Requests\Quality;

use App\Http\Requests\BaseRequest;

/**
 * 质控统计查询参数（接口文档 06 §4.4）。
 *
 * 时间范围：startDate / endDate（含边界，缺省近 30 天）。
 */
class QualityStatisticsRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
            'dept' => ['sometimes', 'nullable', 'string', 'max:100'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'pageSize.max' => 'pageSize 最大为 100',
            'startDate.date' => '开始日期格式非法',
            'endDate.date' => '结束日期格式非法',
        ];
    }

    /**
     * 时间范围参数（缺省近 30 天）。
     *
     * @return array{start: string, end: string}
     */
    public function range(): array
    {
        $start = $this->filled('startDate')
            ? (string) $this->input('startDate')
            : today()->subDays(29)->format('Y-m-d');
        $end = $this->filled('endDate')
            ? (string) $this->input('endDate')
            : today()->format('Y-m-d');

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        return ['start' => $start, 'end' => $end];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'dept' => $this->input('dept'),
            'keyword' => $this->keyword(),
        ];
    }
}
