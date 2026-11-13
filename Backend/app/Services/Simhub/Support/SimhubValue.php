<?php

namespace App\Services\Simhub\Support;

use DateTimeImmutable;

/**
 * SimHub 报文取值与格式归一（接口文档 §2.4 / §2.5）。
 *
 * 约定：
 *   - 时间统一 yyyy-MM-dd HH:mm:ss，东八区无后缀；
 *   - 仅日期 yyyy-MM-dd；读卡 birthDate 为 yyyyMMdd 紧凑格式；
 *   - 缺测保持 null，不用 0 或正常值顶替。
 */
final class SimhubValue
{
    public const DATETIME_FORMAT = 'Y-m-d H:i:s';

    public const DATE_FORMAT = 'Y-m-d';

    public const COMPACT_DATE_FORMAT = 'Ymd';

    public const DEFAULT_PAGE_SIZE = 20;

    public const MAX_PAGE_SIZE = 200;

    /**
     * 去空白，空串按 null 处理。
     */
    public static function string(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value) || is_bool($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    public static function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * 解析 yyyy-MM-dd HH:mm:ss；仅传日期时补 00:00:00。
     */
    public static function dateTime(mixed $value): ?string
    {
        $text = self::string($value);

        if ($text === null) {
            return null;
        }

        foreach ([self::DATETIME_FORMAT, self::DATE_FORMAT] as $format) {
            $parsed = self::parseStrict($format, $text);

            if ($parsed !== null) {
                return $parsed->format(self::DATETIME_FORMAT);
            }
        }

        return null;
    }

    /**
     * 解析 yyyy-MM-dd 或 yyyy-MM-dd HH:mm:ss，返回日期部分。
     */
    public static function date(mixed $value): ?string
    {
        $text = self::string($value);

        if ($text === null) {
            return null;
        }

        foreach ([self::DATE_FORMAT, self::DATETIME_FORMAT] as $format) {
            $parsed = self::parseStrict($format, $text);

            if ($parsed !== null) {
                return $parsed->format(self::DATE_FORMAT);
            }
        }

        return null;
    }

    /**
     * 读卡 birthDate 紧凑格式：yyyyMMdd → yyyy-MM-dd。
     *
     * 文档 §3.3 明确要求 createFromFormat('Ymd')，不得用 strtotime 猜测。
     */
    public static function compactDate(mixed $value): ?string
    {
        $text = self::string($value);

        if ($text === null) {
            return null;
        }

        $parsed = self::parseStrict(self::COMPACT_DATE_FORMAT, $text);

        return $parsed?->format(self::DATE_FORMAT);
    }

    /**
     * 年龄形如 "33岁" / "2岁5月"：取数字部分，解析失败置空。
     */
    public static function ageYears(mixed $value): ?int
    {
        $text = self::string($value);

        if ($text === null || preg_match('/^(\d+)/u', $text, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * 取后 4 位（身份证号展示辅助）。
     */
    public static function last4(mixed $value): ?string
    {
        $text = self::string($value);

        if ($text === null || mb_strlen($text) < 4) {
            return null;
        }

        return mb_substr($text, -4);
    }

    /**
     * 只保留白名单键，并丢弃 null / 空白串；0 与 false 保留。
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $allowed
     * @return array<string, mixed>
     */
    public static function query(array $filters, array $allowed): array
    {
        $query = [];

        foreach ($allowed as $key) {
            if (! array_key_exists($key, $filters)) {
                continue;
            }

            $value = $filters[$key];

            if (is_string($value)) {
                $value = trim($value);

                if ($value === '') {
                    continue;
                }
            }

            if ($value === null) {
                continue;
            }

            $query[$key] = $value;
        }

        return $query;
    }

    /**
     * 分页入参：page 默认 1；pageSize 默认 20、上限 200（文档 §2.4）。
     *
     * @param  array<string, mixed>  $filters
     * @return array{page: int, pageSize: int}
     */
    public static function pageParams(array $filters): array
    {
        $page = self::intOrNull($filters['page'] ?? null) ?? 1;
        $pageSize = self::intOrNull($filters['pageSize'] ?? null) ?? self::DEFAULT_PAGE_SIZE;

        return [
            'page' => max(1, $page),
            'pageSize' => $pageSize < 1 ? self::DEFAULT_PAGE_SIZE : min($pageSize, self::MAX_PAGE_SIZE),
        ];
    }

    /**
     * 模拟器分页外壳归一为主系统 PageResult 结构。
     *
     * 注意：翻页超出时 list 为空但 total 仍为真实值，
     * 同步任务以 total 判断是否拉完（文档 §2.4）。
     *
     * @param  array<string, mixed>  $data
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, mixed>}
     */
    public static function page(array $data): array
    {
        $list = $data['list'] ?? [];

        if (! is_array($list)) {
            $list = [];
        }

        return [
            'pageNum' => max(1, self::intOrNull($data['page'] ?? null) ?? 1),
            'pageSize' => max(0, self::intOrNull($data['pageSize'] ?? null) ?? self::DEFAULT_PAGE_SIZE),
            'total' => max(0, self::intOrNull($data['total'] ?? null) ?? count($list)),
            'list' => array_values($list),
        ];
    }

    private static function parseStrict(string $format, string $text): ?DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!'.$format, $text);

        if ($parsed === false) {
            return null;
        }

        $errors = DateTimeImmutable::getLastErrors();

        if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }

        return $parsed;
    }
}
