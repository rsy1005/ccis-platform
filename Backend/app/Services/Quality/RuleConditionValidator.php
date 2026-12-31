<?php

namespace App\Services\Quality;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;

/**
 * 规则条件表达式校验（接口文档 06 §4.3）。
 *
 * condition_json 结构：{ metric, operator, value }；
 * metric 必须存在于指标注册表，operator 取 eq/ne/gt/gte/lt/lte，value 为数值。
 */
class RuleConditionValidator
{
    private const OPERATORS = ['eq', 'ne', 'gt', 'gte', 'lt', 'lte'];

    private const OPERATOR_LABELS = [
        'eq' => '等于',
        'ne' => '不等于',
        'gt' => '大于',
        'gte' => '大于等于',
        'lt' => '小于',
        'lte' => '小于等于',
    ];

    public function __construct(
        private readonly RuleMetricRegistry $registry,
    ) {}

    /**
     * 操作符中文展示名（前端条件构造器下拉）。
     *
     * @return array<string, string>
     */
    public function operators(): array
    {
        return self::OPERATOR_LABELS;
    }

    /**
     * 校验并归一化条件表达式，非法直接抛 422。
     *
     * @param  array<string, mixed>|null  $condition
     * @return array{metric: string, operator: string, value: float}
     */
    public function validate(?array $condition): array
    {
        if ($condition === null || ! isset($condition['metric'], $condition['operator'], $condition['value'])) {
            throw new BusinessException('规则条件不完整，需要 metric / operator / value 三个字段', ResponseCode::PARAM_ILLEGAL);
        }

        $metric = (string) $condition['metric'];

        if (! $this->registry->has($metric)) {
            throw new BusinessException("规则指标 {$metric} 不在指标注册表内", ResponseCode::PARAM_ILLEGAL);
        }

        $operator = (string) $condition['operator'];

        if (! in_array($operator, self::OPERATORS, true)) {
            throw new BusinessException("规则操作符 {$operator} 非法，允许：eq/ne/gt/gte/lt/lte", ResponseCode::PARAM_ILLEGAL);
        }

        if (! is_numeric($condition['value'])) {
            throw new BusinessException('规则阈值 value 必须为数值', ResponseCode::PARAM_ILLEGAL);
        }

        return [
            'metric' => $metric,
            'operator' => $operator,
            'value' => (float) $condition['value'],
        ];
    }

    /**
     * 指标值与阈值比较。
     */
    public function matches(float $metricValue, string $operator, float $threshold): bool
    {
        return match ($operator) {
            'eq' => $metricValue === $threshold,
            'ne' => $metricValue !== $threshold,
            'gt' => $metricValue > $threshold,
            'gte' => $metricValue >= $threshold,
            'lt' => $metricValue < $threshold,
            'lte' => $metricValue <= $threshold,
            default => false,
        };
    }
}
