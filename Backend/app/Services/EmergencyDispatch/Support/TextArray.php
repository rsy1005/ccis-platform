<?php

namespace App\Services\EmergencyDispatch\Support;

/**
 * PostgreSQL text[] 取值归一化。
 *
 * PDO 可能返回数组，也可能返回 "{胸痛,胸闷}" 字符串，
 * 救治方案关键字匹配前统一转成字符串数组。
 */
final class TextArray
{
    /**
     * @return array<int, string>
     */
    public static function toArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('strval', $value), fn ($item) => $item !== ''));
        }

        if (! is_string($value)) {
            return [];
        }

        $value = trim($value, '{} ');

        if ($value === '') {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($item) => trim($item, "\" '"), explode(',', $value)),
            fn ($item) => $item !== ''
        ));
    }
}
