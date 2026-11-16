<?php

namespace App\Services\EmergencyDispatch\DispatchTask;

use App\Enums\Ems\AmbulanceStatus;
use App\Models\EmsAmbulance;
use App\Models\User;
use App\Services\EmergencyDispatch\Support\AmbulanceAvailabilityService;
use App\Support\Query\LikePattern;

/**
 * 派车车辆下拉查询（接口文档 01A §4.1）。
 *
 * 面向「手动创建调度任务」弹窗的派车车辆选择，只返回当前可派车辆：
 * 在线 + 待命 + 无进行中任务。精简字段、不分页、按车牌号升序。
 */
class VehicleOptionListService
{
    public function __construct(
        private readonly AmbulanceAvailabilityService $availability,
    ) {}

    /**
     * @param  array{org_id: ?int, keyword: ?string, limit: int}  $filters
     * @return array<string, mixed>
     */
    public function list(array $filters, ?User $operator = null): array
    {
        $orgId = $filters['org_id'] ?? ($operator?->org_id === null ? null : (int) $operator->org_id);
        $limit = (int) ($filters['limit'] ?? 50);

        $query = EmsAmbulance::query()
            ->select([
                'id', 'vehicle_code', 'plate_no', 'vehicle_type', 'org_id',
                'status', 'online', 'current_driver_name', 'crew_names', 'last_located_at',
            ])
            ->with('organization:id,name')
            ->where('online', true)
            ->where('status', AmbulanceStatus::STANDBY->value)
            ->whereNotIn('id', $this->availability->occupiedAmbulanceIds())
            ->when($orgId !== null, fn ($q) => $q->where('org_id', $orgId));

        $keyword = $filters['keyword'] ?? null;
        if ($keyword !== null) {
            $pattern = LikePattern::contains($keyword);

            if ($pattern !== null) {
                $query->where(function ($w) use ($pattern) {
                    $w->where('plate_no', 'like', $pattern)
                        ->orWhere('vehicle_code', 'like', $pattern);
                });
            }
        }

        $total = (clone $query)->count();

        $vehicles = $query
            ->orderBy('plate_no', 'asc')
            ->limit($limit)
            ->get();

        return [
            'total' => $total,
            'list' => $vehicles->map(fn (EmsAmbulance $vehicle) => $this->present($vehicle))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(EmsAmbulance $vehicle): array
    {
        $status = AmbulanceStatus::tryFrom((string) $vehicle->status);

        return [
            'id' => (string) $vehicle->id,
            'vehicleCode' => $vehicle->vehicle_code,
            'plateNo' => $vehicle->plate_no,
            'vehicleType' => $vehicle->vehicle_type,
            'orgId' => $vehicle->org_id === null ? null : (string) $vehicle->org_id,
            'orgName' => $vehicle->organization?->name,
            'status' => $vehicle->status,
            'statusName' => $status?->label(),
            'online' => (bool) $vehicle->online,
            'currentDriverName' => $vehicle->current_driver_name,
            'crewNames' => $vehicle->crew_names ?? [],
            'lastLocatedAt' => $vehicle->last_located_at?->format('Y-m-d H:i:s'),
        ];
    }
}
