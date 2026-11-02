<?php

namespace App\Services\Device;

use App\Http\Requests\Device\DeviceListRequest;
use App\Models\DevDevice;
use App\Services\Device\Concerns\MapsDeviceRow;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * 设备列表（接口文档 02 §4.4.1）。
 *
 * 只读镜像查询：筛选（类型/状态/采集状态/机构/科室/床位/关键字）+
 * 白名单排序 + 标准分页，关联机构/科室/床位/患者取展示名。
 */
class DeviceListService
{
    use MapsDeviceRow;

    /**
     * 排序白名单：别名 => 列名（手册 三、SQL 性能规范：排序走白名单）。
     */
    private const SORTABLE = [
        'updatedAt' => 'updated_at',
        'createdAt' => 'created_at',
        'code' => 'device_code',
        'syncedAt' => 'synced_at',
    ];

    /**
     * @return array{pageNum: int, pageSize: int, total: int, list: array}
     */
    public function handle(DeviceListRequest $request): array
    {
        $query = DevDevice::query()
            ->select([
                'id', 'device_code', 'name', 'device_type', 'model',
                'org_id', 'dept_id', 'bed_id', 'patient_id',
                'status', 'collection_status',
                'ext_source', 'ext_id', 'synced_at', 'sync_status', 'updated_at',
            ])
            ->with([
                'organization:id,name',
                'department:id,name',
                'bed:id,bed_no',
                'patient:id,name',
            ]);

        $this->applyFilters($query, $request);

        $sort = $request->sort(self::SORTABLE, 'updated_at');
        $query->orderBy($sort['column'], $sort['direction'])->orderBy('id');

        $pagination = $request->paginationData();
        $paginator = $query->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = array_map(
            fn (DevDevice $device) => $this->mapDevice($device),
            $paginator->items()
        );

        return $result;
    }

    /**
     * 组装筛选条件：精确匹配走等值，关键字走转义后的 LIKE。
     */
    private function applyFilters(Builder $query, DeviceListRequest $request): void
    {
        foreach (['type' => 'device_type', 'status' => 'status', 'collectionStatus' => 'collection_status'] as $param => $column) {
            if ($value = $request->input($param)) {
                $query->where($column, $value);
            }
        }

        foreach (['orgId' => 'org_id', 'deptId' => 'dept_id', 'bedId' => 'bed_id'] as $param => $column) {
            if ($value = $request->input($param)) {
                $query->where($column, $value);
            }
        }

        $pattern = LikePattern::contains($request->keyword());
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern) {
                $q->where('device_code', 'like', $pattern)
                    ->orWhere('name', 'like', $pattern)
                    ->orWhere('model', 'like', $pattern);
            });
        }
    }
}
