<?php

namespace App\Http\Requests\Concerns;

/**
 * 标准分页参数（接口文档总览 §2：pageNum / pageSize，默认 20、上限 100）。
 *
 * 默认值与上限统一读 config/project.php，禁止各 Request 自己写 20 / 100，
 * 否则改一次口径要全项目搜一遍。
 *
 * 用法：列表类 FormRequest use 本 Trait，在 rules() 中合并 paginationRules()，
 * 用 paginationData() 取带默认值的参数传给 Service。
 */
trait StandardPagination
{
    /**
     * 分页参数校验规则。
     *
     * @return array<string, array<int, string>>
     */
    public function paginationRules(): array
    {
        return [
            'pageNum' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:'.$this->maxPageSize()],
        ];
    }

    /**
     * 分页参数校验消息。
     *
     * @return array<string, string>
     */
    public function paginationMessages(): array
    {
        return [
            'pageNum.integer' => 'pageNum 必须为整数',
            'pageNum.min' => 'pageNum 最小为 1',
            'pageSize.integer' => 'pageSize 必须为整数',
            'pageSize.min' => 'pageSize 最小为 1',
            'pageSize.max' => 'pageSize 最大为 '.$this->maxPageSize(),
        ];
    }

    /**
     * 取分页参数（含默认值处理）。
     *
     * @return array{pageNum: int, pageSize: int}
     */
    public function paginationData(): array
    {
        return [
            'pageNum' => max(1, (int) $this->input('pageNum', 1)),
            'pageSize' => min(
                $this->maxPageSize(),
                max(1, (int) $this->input('pageSize', $this->defaultPageSize()))
            ),
        ];
    }

    private function defaultPageSize(): int
    {
        return max(1, (int) config('project.pagination.default_size', 20));
    }

    private function maxPageSize(): int
    {
        return max($this->defaultPageSize(), (int) config('project.pagination.max_size', 100));
    }
}
