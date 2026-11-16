<?php

namespace App\Services\Vehicle;

use App\Http\Requests\Vehicle\VehicleListRequest;
use App\Models\EmsAmbulance;
use App\Support\PageResult;
use App\Support\Query\LikePattern;

/**
 * 车辆台账列表查询（接口文档 01 §4.5.1）。
 *
 * 只读；台账由 120/车队平台同步，本系统不提供新增/修改/删除入口。
 * 当班司机与车组、最新定位均为 ems_ambulance 上的冗余快照，直接读列即可。
 */
class VehicleListQueryService
{
    public function list(VehicleListRequest $request): array
    {
        $page = $request->paginationData();
        $keyword = $request->keyword();

        $query = EmsAmbulance::query()
            ->select([
                'id', 'vehicle_code', 'plate_no', 'vehicle_type', 'org_id',
                'status', 'online', 'current_driver_id', 'current_driver_name',
                'crew_names', 'ext_source', 'ext_id', 'synced_at', 'sync_status',
                'last_located_at',
            ])
            ->with('organization:id,name')
            ->when($request->input('orgId') !== null, fn ($q) => $q->where('org_id', $request->input('orgId')))
            ->when($request->input('status') !== null, fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->input('online') !== null, fn ($q) => $q->where('online', (bool) $request->input('online')))
            ->when($keyword !== null, function ($q) use ($keyword) {
                $pattern = LikePattern::contains($keyword);

                $q->where(function ($w) use ($pattern) {
                    $w->where('plate_no', 'like', $pattern)
                        ->orWhere('vehicle_code', 'like', $pattern);
                });
            })
            ->orderBy('id', 'desc');

        $paginator = $query->paginate($page['pageSize'], ['*'], 'pageNum', $page['pageNum']);

        $list = $paginator->getCollection()->map(fn (EmsAmbulance $vehicle) => $this->presentItem($vehicle));

        $paginator->setCollection($list);

        return PageResult::from($paginator);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentItem(EmsAmbulance $vehicle): array
    {
        $row = $vehicle->toArray();
        unset($row['organization']);

        return array_merge($row, [
            'orgName' => $vehicle->organization?->name,
        ]);
    }
}
