<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\StandardPagination;
use App\Support\Query\SortWhitelist;
use App\Support\Serialization\NameConverter;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FormRequest 基类。
 *
 * 只收敛「每个列表接口都要写一遍」的东西，不做业务校验：
 *   - 分页参数规则与默认值（StandardPagination）；
 *   - 排序白名单解析（禁止前端随便传字段进 orderBy）；
 *   - keyword 取值（空串归一为 null，Service 不必反复 trim）。
 *
 * 权限校验不放这里：本项目的权限是页面/动作级，登录模块落地后由
 * 独立中间件统一处理，避免每个 Request 复制一遍。
 */
abstract class BaseRequest extends FormRequest
{
    use StandardPagination;

    /**
     * 参数校验与授权分离：授权交给中间件与 Policy。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 解析排序参数，返回可直接用于 orderBy 的列名与方向。
     *
     * @param  array<array-key, string>  $allowed  别名 => 列名
     * @return array{column: string, direction: string}
     */
    public function sort(array $allowed, string $default = 'id', string $defaultDirection = 'desc'): array
    {
        return SortWhitelist::make($allowed, $default, $defaultDirection)
            ->resolve($this->input('sortBy'), $this->input('sortOrder'));
    }

    /**
     * 关键字：去空格，空串视为未传。
     */
    public function keyword(): ?string
    {
        $keyword = trim((string) $this->input('keyword', ''));

        return $keyword === '' ? null : $keyword;
    }

    /**
     * 校验通过的入参转 snake_case（只转顶层键），便于直接拼入库字段。
     *
     * @return array<string, mixed>
     */
    public function validatedSnake(): array
    {
        return NameConverter::snakeizeKeys($this->validated());
    }
}
