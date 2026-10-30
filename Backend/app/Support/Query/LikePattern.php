<?php

namespace App\Support\Query;

/**
 * 模糊查询条件构造。
 *
 * 两件事必须一起做，否则要么查错、要么全表扫：
 *   1. 转义 % _ \ —— 否则用户输入 "%" 就变成「匹配全部」；
 *   2. 只提供 contains / startsWith，不提供 endsWith ——
 *      LIKE '%abc' 无法走索引（后端手册三、SQL 性能规范）。
 */
final class LikePattern
{
    /**
     * 包含匹配：LIKE '%关键字%'。空关键字返回 null，调用方据此跳过该条件。
     */
    public static function contains(?string $keyword): ?string
    {
        $keyword = trim((string) $keyword);

        return $keyword === '' ? null : '%'.self::escape($keyword).'%';
    }

    /**
     * 前缀匹配：LIKE '关键字%'（可走索引）。
     */
    public static function startsWith(?string $keyword): ?string
    {
        $keyword = trim((string) $keyword);

        return $keyword === '' ? null : self::escape($keyword).'%';
    }

    /**
     * 转义 LIKE 元字符。PostgreSQL / MySQL 默认转义符均为反斜杠。
     */
    public static function escape(string $value): string
    {
        return str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $value
        );
    }
}
