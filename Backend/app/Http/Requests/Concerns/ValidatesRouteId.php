<?php

namespace App\Http\Requests\Concerns;

/**
 * 把路径参数并入 FormRequest 校验数据。
 *
 * Laravel 的 FormRequest::validationData() 只返回 $this->all()（query + body），
 * 不包含路径参数（{id}）。需要校验路径 ID 的请求 use 本 Trait，
 * 使 rules() 里的 id 规则能校验到路径参数；路径参数优先于请求体同名键。
 */
trait ValidatesRouteId
{
    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return array_merge($this->all(), $this->route()?->parameters() ?? []);
    }
}
