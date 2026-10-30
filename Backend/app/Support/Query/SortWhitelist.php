<?php

namespace App\Support\Query;

/**
 * 排序白名单（后端代码开发规则手册 三、SQL 性能规范）。
 *
 * 排序字段必须由后端显式声明，禁止前端传什么就 orderBy 什么：
 *   - 未声明的字段一律回落到默认排序，不报错、不拼进 SQL；
 *   - 方向只认 asc / desc，其余按默认方向。
 *
 * 用法：
 *   $sort = SortWhitelist::make(['createdAt' => 'created_at', 'id'], 'id')
 *       ->resolve($request->input('sortBy'), $request->input('sortOrder'));
 *   $query->orderBy($sort['column'], $sort['direction']);
 */
final class SortWhitelist
{
    /**
     * @param  array<string, string>  $allowed  别名 => 列名
     */
    private function __construct(
        private readonly array $allowed,
        private readonly string $default,
        private readonly string $defaultDirection,
    ) {}

    /**
     * @param  array<array-key, string>  $allowed
     */
    public static function make(array $allowed, string $default, string $defaultDirection = 'desc'): self
    {
        $normalized = [];

        foreach ($allowed as $alias => $column) {
            if (is_int($alias)) {
                $normalized[$column] = $column;
            } else {
                $normalized[$alias] = $column;
            }
        }

        return new self(
            $normalized,
            $default,
            strtolower($defaultDirection) === 'asc' ? 'asc' : 'desc'
        );
    }

    /**
     * @return array{column: string, direction: string}
     */
    public function resolve(?string $sortBy, ?string $sortOrder): array
    {
        $column = $this->allowed[$sortBy ?? ''] ?? $this->allowed[$this->default] ?? $this->default;

        $direction = match (strtolower(trim((string) $sortOrder))) {
            'asc' => 'asc',
            'desc' => 'desc',
            default => $this->defaultDirection,
        };

        return [
            'column' => $column,
            'direction' => $direction,
        ];
    }
}
