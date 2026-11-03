<?php

namespace App\Models\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * PostgreSQL 原生数组（text[] / varchar[]）读写。
 *
 * PDO pgsql 把原生数组以文本形式返回（如 {王五,赵六}），Eloquent 的 array/json
 * cast 走 json_decode，无法处理该格式，故提供专用 cast。
 */
class PgTextArray implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return array_values($value);
        }

        $value = trim((string) $value);

        if ($value === '' || $value === '{}') {
            return [];
        }

        // 去掉首尾花括号后按逗号切分，元素两端双引号一并去掉。
        $inner = substr($value, 1, -1);

        return array_map(
            fn (string $item) => trim(trim($item), '"'),
            explode(',', $inner)
        );
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_array($value)) {
            $value = [$value];
        }

        $items = array_map(
            fn ($item) => '"'.addcslashes((string) $item, '"\\').'"',
            $value
        );

        return '{'.implode(',', $items).'}';
    }
}
