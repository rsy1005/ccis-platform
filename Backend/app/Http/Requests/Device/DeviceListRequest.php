<?php

namespace App\Http\Requests\Device;

use App\Enums\DeviceCollectionStatus;
use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 设备列表查询参数（接口文档 02 §4.4.1）。
 *
 * 只读镜像列表：仅校验与收敛入参，组装查询在 DeviceListService。
 */
class DeviceListRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->paginationRules(), [
            'type' => ['nullable', 'string', DeviceType::rule()],
            'status' => ['nullable', 'string', DeviceStatus::rule()],
            'collectionStatus' => ['nullable', 'string', DeviceCollectionStatus::rule()],
            'orgId' => ['nullable', new Id('机构 ID 格式不正确')],
            'deptId' => ['nullable', new Id('科室 ID 格式不正确')],
            'bedId' => ['nullable', new Id('床位 ID 格式不正确')],
            'keyword' => ['nullable', 'string', 'max:64'],
            'sortBy' => ['nullable', 'string', 'max:32'],
            'sortOrder' => ['nullable', 'string', 'max:8'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->paginationMessages(), [
            'type.Illuminate\Validation\Rules\Enum' => '设备类型不正确',
            'status.Illuminate\Validation\Rules\Enum' => '设备状态不正确',
            'collectionStatus.Illuminate\Validation\Rules\Enum' => '采集状态不正确',
            'keyword.max' => '关键字最长 64 个字符',
        ]);
    }
}
