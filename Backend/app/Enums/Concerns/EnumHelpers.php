<?php

namespace App\Enums\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum as EnumRule;

/**
 * 枚举通用能力（后端代码开发规则手册 三.3.1：状态、类型、分类一律用枚举码）。
 *
 * 用途：
 *   - values() / labels() / options() 给前端字典与下拉；
 *   - rule() 直接用于 FormRequest 校验，避免各处手写 in:...；
 *   - label() 默认取 case 名，需要中文展示时在枚举内覆写。
 *
 * 约束：枚举值一律英文码，中文只作展示；禁止把中文存进数据库。
 */
trait EnumHelpers
{
    /**
     * 全部取值。
     *
     * @return array<int, int|string>
     */
    public static function values(): array
    {
        return array_column(static::cases(), 'value');
    }

    /**
     * 全部 case 名。
     *
     * @return array<int, string>
     */
    public static function names(): array
    {
        return array_column(static::cases(), 'name');
    }

    /**
     * 取值 => 展示文案。
     *
     * @return array<int|string, string>
     */
    public static function labels(): array
    {
        $labels = [];

        foreach (static::cases() as $case) {
            $labels[$case->value] = $case->label();
        }

        return $labels;
    }

    /**
     * 前端下拉/字典格式：[{ label, value }]。
     *
     * @return array<int, array{label: string, value: int|string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (static::cases() as $case) {
            $options[] = [
                'label' => $case->label(),
                'value' => $case->value,
            ];
        }

        return $options;
    }

    /**
     * 校验规则（Laravel 原生枚举规则）。
     */
    public static function rule(): EnumRule
    {
        return Rule::enum(static::class);
    }

    /**
     * 展示文案：默认 case 名，需要中文时在枚举内覆写本方法。
     */
    public function label(): string
    {
        return $this->name;
    }

    /**
     * 是否属于给定枚举之一（用于状态流转判断）。
     */
    public function is(self ...$cases): bool
    {
        return in_array($this, $cases, true);
    }
}
