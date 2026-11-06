<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * 统一分页响应结构（接口文档总览 §2：分页 data 为 { pageNum, pageSize, total, list }）。
 *
 * 外层统一走 Result（code/msg/data/success/trace_id），
 * 分页数据一律经由本类组装，禁止各 Controller 自行拼装字段名不一致的分页结构。
 */
class PageResult
{
    /**
     * 将 Laravel 分页器转换为统一分页结构。
     *
     * @param  array|null  $list  已格式化的列表数据；为空时直接使用分页器条目
     * @return array{pageNum: int, pageSize: int, total: int, list: array}
     */
    public static function from(LengthAwarePaginator $paginator, ?array $list = null): array
    {
        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => $list ?? $paginator->items(),
        ];
    }
}
