<?php

namespace App\Services\Vehicle;

use App\Enums\SyncStatus;
use App\Models\EmsAmbulance;
use App\Models\AmbulanceShift;

/**
 * 班组排班查询（接口文档 01 §4.5.3）。
 *
 * 只读；排班由外部（120/车队系统）维护，后端不做假数据兜底、不本地补录。
 */
class VehicleShiftQueryService
{
    public function list(string $vehicleId, ?string $date, ?string $shiftType): array
    {
        EmsAmbulance::query()->findOrFail($vehicleId);

        $date ??= now()->toDateString();

        $shifts = AmbulanceShift::query()
            ->select(['id', 'shift_date', 'shift_type', 'start_at', 'end_at'])
            ->where('ambulance_id', $vehicleId)
            ->whereDate('shift_date', $date)
            ->when($shiftType !== null, fn ($q) => $q->where('shift_type', $shiftType))
            ->orderBy('start_at')
            ->with(['crew:id,owner_id,owner_type,name,role'])
            ->get();

        return [
            'vehicleId' => (string) $vehicleId,
            'date' => $date,
            'syncStatus' => $shifts->isEmpty() ? SyncStatus::NONE->value : SyncStatus::OK->value,
            'list' => $shifts->map(fn (AmbulanceShift $shift) => [
                'id' => (string) $shift->id,
                'shiftDate' => $shift->shift_date?->format('Y-m-d'),
                'shiftType' => $shift->shift_type,
                'startAt' => $shift->start_at?->format('Y-m-d H:i:s'),
                'endAt' => $shift->end_at?->format('Y-m-d H:i:s'),
                'crew' => $shift->crew->map(fn ($member) => [
                    'name' => $member->name,
                    'role' => $member->role,
                ])->values()->all(),
            ])->values()->all(),
        ];
    }
}
