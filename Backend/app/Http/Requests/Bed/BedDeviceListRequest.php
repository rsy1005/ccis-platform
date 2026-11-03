<?php

namespace App\Http\Requests\Bed;

use App\Http\Requests\BaseRequest;

/**
 * 床位绑定设备列表查询参数（接口文档 4.3.8）。
 *
 * path 上的床位 ID 一并纳入校验（见 prepareForValidation），
 * 非数字直接判参数错误；status / type 为可选过滤条件，
 * type 无 CHECK 约束（文档仅示例 MONITOR / CAMERA），故只限长度不枚举。
 */
class BedDeviceListRequest extends BaseRequest
{
    /**
     * path 参数默认不进入 FormRequest 校验数据，显式并入。
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }

    public function rules(): array
    {
        return array_merge([
            'id' => ['required', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:32'],
            'type' => ['nullable', 'string', 'max:32'],
        ], $this->paginationRules());
    }

    public function messages(): array
    {
        return array_merge([
            'id.required' => '床位ID不能为空',
            'id.integer' => '床位ID必须为整数',
            'id.min' => '床位ID必须大于0',
            'status.string' => '设备状态格式不正确',
            'status.max' => '设备状态长度不能超过32个字符',
            'type.string' => '设备类型格式不正确',
            'type.max' => '设备类型长度不能超过32个字符',
        ], $this->paginationMessages());
    }
}
