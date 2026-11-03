<?php

namespace App\Http\Requests\Bed;

use App\Http\Requests\BaseRequest;
use App\Models\Bed;

/**
 * 床位列表查询参数（接口文档 4.3.4）。
 *
 * bedStatus 文档口径：仅 AVAILABLE / OCCUPIED 两值（预留/清洁/维护
 * 归入"其他"、列表默认不显示，见 Service 的默认过滤说明）。
 */
class BedListRequest extends BaseRequest
{
    public function rules(): array
    {
        return array_merge([
            'bedNo' => ['nullable', 'string', 'max:16'],
            'bedStatus' => ['nullable', 'in:'.implode(',', [Bed::STATUS_AVAILABLE, Bed::STATUS_OCCUPIED])],
            'bedType' => ['nullable', 'in:'.implode(',', [
                Bed::TYPE_GENERAL,
                Bed::TYPE_ICU,
                Bed::TYPE_ISOLATION,
                Bed::TYPE_EMERGENCY,
                Bed::TYPE_OBSERVATION,
            ])],
            'deptId' => ['nullable', 'string', 'max:191'],
            'hospitalId' => ['nullable', 'string', 'max:191'],
            'keyword' => ['nullable', 'string', 'max:191'],
        ], $this->paginationRules());
    }

    public function messages(): array
    {
        return array_merge([
            'bedNo.string' => '床号格式不正确',
            'bedNo.max' => '床号长度不能超过16个字符',
            'bedStatus.in' => '床位状态取值不正确，仅支持 AVAILABLE / OCCUPIED',
            'bedType.in' => '床位类型取值不正确',
            'deptId.string' => '科室ID格式不正确',
            'deptId.max' => '科室ID长度不能超过191个字符',
            'hospitalId.string' => '医院ID格式不正确',
            'hospitalId.max' => '医院ID长度不能超过191个字符',
            'keyword.string' => '关键字格式不正确',
            'keyword.max' => '关键字长度不能超过191个字符',
        ], $this->paginationMessages());
    }
}
