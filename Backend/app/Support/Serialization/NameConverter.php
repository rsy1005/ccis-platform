<?php

namespace App\Support\Serialization;

use Illuminate\Support\Str;

/**
 * 键名风格转换：数据库 snake_case ↔ 接口 camelCase。
 *
 * 接口文档总览 §2：JSON 字段使用小驼峰，数据库列名用下划线。
 * 转换只作用于**键名**，不碰值，也不递归进业务 JSON 字段（payload 等），
 * 避免把外部报文里的键误改成别的语义。
 */
final class NameConverter
{
    /**
     * snake_case → camelCase。
     */
    public static function camel(string $key): string
    {
        return Str::camel($key);
    }

    /**
     * camelCase → snake_case。
     */
    public static function snake(string $key): string
    {
        return Str::snake($key);
    }

    /**
     * 只转换顶层键名。
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function camelizeKeys(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $result[is_string($key) ? self::camel($key) : $key] = $value;
        }

        return $result;
    }

    /**
     * 只转换顶层键名。
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function snakeizeKeys(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $result[is_string($key) ? self::snake($key) : $key] = $value;
        }

        return $result;
    }

    /**
     * 递归转换键名（仅用于纯前端入参，不得用于外部报文 payload）。
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function snakeizeRecursive(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $converted = is_string($key) ? self::snake($key) : $key;

            if (is_array($value)) {
                $value = self::isList($value)
                    ? array_map(
                        fn ($item) => is_array($item) ? self::snakeizeRecursive($item) : $item,
                        $value
                    )
                    : self::snakeizeRecursive($value);
            }

            $result[$converted] = $value;
        }

        return $result;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function isList(array $data): bool
    {
        return array_keys($data) === range(0, count($data) - 1);
    }
}
