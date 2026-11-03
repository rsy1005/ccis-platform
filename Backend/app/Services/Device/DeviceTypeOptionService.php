<?php

namespace App\Services\Device;

use App\Enums\DeviceType;
use App\Models\DevDevice;

/**
 * 设备类型选项（接口文档 02 §4.4.3）。
 *
 * 返回全部枚举类型（含 count=0），顺序固定为枚举定义顺序；
 * 统计自动排除软删除（SoftDeletes 全局作用域）。
 */
class DeviceTypeOptionService
{
    /**
     * @return array{total: int, options: array<int, array{value: string, name: string, count: int}>}
     */
    public function handle(): array
    {
        $counts = DevDevice::query()
            ->selectRaw('device_type, count(*) as aggregate')
            ->groupBy('device_type')
            ->pluck('aggregate', 'device_type');

        $options = [];
        foreach (DeviceType::cases() as $type) {
            $options[] = [
                'value' => $type->value,
                'name' => $type->label(),
                'count' => (int) ($counts[$type->value] ?? 0),
            ];
        }

        return [
            'total' => (int) $counts->sum(),
            'options' => $options,
        ];
    }
}
