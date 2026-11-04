<?php

namespace App\Http\Requests\GrassrootsMonitor;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Validator;

/**
 * 体征时序查询参数（接口文档 02 §4.6.5）。
 *
 * 时间窗两种取法二选一：startAt/endAt 显式区间，或 hours 回看窗口（默认 24）。
 */
class GrassrootsMonitorAdmissionVitalsTimelineRequest extends BaseRequest
{
    /** 可选指标全集（clin_vital 列 + NEWS） */
    public const METRICS = ['hr', 'spo2', 'rr', 'temp', 'nibp', 'news'];

    /** 默认最大点数与上限 */
    public const DEFAULT_MAX_POINTS = 500;

    public const MAX_POINTS_LIMIT = 1000;

    /** 默认回看小时数 */
    public const DEFAULT_HOURS = 24;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'metrics' => ['nullable', 'string', 'max:100', 'regex:/^(hr|spo2|rr|temp|nibp|news)(,(hr|spo2|rr|temp|nibp|news))*$/'],
            'startAt' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'endAt' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'hours' => ['nullable', 'integer', 'min:1', 'max:72'],
            'interval' => ['nullable', 'string', 'in:5m,1h'],
            'maxPoints' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_POINTS_LIMIT],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'metrics.max' => 'metrics 参数过长',
            'metrics.regex' => 'metrics 仅支持 hr,spo2,rr,temp,nibp,news 的逗号组合',
            'startAt.date_format' => 'startAt 格式须为 YYYY-MM-DD HH:MM:SS',
            'endAt.date_format' => 'endAt 格式须为 YYYY-MM-DD HH:MM:SS',
            'hours.integer' => 'hours 须为整数',
            'hours.min' => 'hours 取值范围为 1—72',
            'hours.max' => 'hours 取值范围为 1—72',
            'interval.in' => 'interval 仅支持 5m / 1h',
            'maxPoints.min' => 'maxPoints 至少为 1',
            'maxPoints.max' => 'maxPoints 上限为 1000',
        ];
    }

    /**
     * 时间窗互斥校验：hours 与 startAt/endAt 不可混用。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $hasRange = $this->filled('startAt') || $this->filled('endAt');

            if ($this->filled('hours') && $hasRange) {
                $v->errors()->add('hours', 'hours 与 startAt/endAt 二选一，不可同时传');
            }
        });
    }

    /**
     * 指标列表（逗号分隔，去重保序，缺省全部指标）。
     *
     * @return array<int, string>
     */
    public function metricList(): array
    {
        $raw = trim((string) $this->input('metrics', ''));

        if ($raw === '') {
            return self::METRICS;
        }

        $requested = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)))));

        $valid = array_values(array_intersect(self::METRICS, $requested));

        return $valid === [] ? self::METRICS : $valid;
    }
}
