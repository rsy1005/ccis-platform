<?php

namespace App\Services\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\AmbulanceShift;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;

/**
 * 车辆详情查询（接口文档 01 §4.5.2）。
 *
 * 返回完整台账、当前未完结调度任务、关联事件摘要、当日班组、车载设备与最新定位。
 * 当班司机与车组为 ems_ambulance 冗余快照（current_driver_* / crew_names）。
 */
class VehicleDetailQueryService
{
    public function detail(string $id): array
    {
        $vehicle = EmsAmbulance::query()
            ->select([
                'id', 'vehicle_code', 'plate_no', 'vehicle_type', 'model', 'org_id',
                'status', 'online', 'current_driver_id', 'current_driver_name',
                'crew_names', 'last_location_lng', 'last_location_lat', 'last_located_at',
                'ext_source', 'ext_id', 'synced_at', 'sync_status',
            ])
            ->with([
                'organization:id,name',
                'dispatchTasks' => fn ($q) => $q
                    ->select(['id', 'ambulance_id', 'event_id', 'task_no', 'status'])
                    ->whereNotIn('status', EmsDispatchTask::TERMINAL_STATUSES)
                    ->orderByDesc('id')
                    ->limit(1)
                    ->with('event:id,event_no,status,risk_level,chief_complaint'),
                'shifts' => fn ($q) => $q
                    ->select(['id', 'ambulance_id', 'shift_date', 'shift_type', 'start_at', 'end_at'])
                    ->whereDate('shift_date', now()->toDateString())
                    ->orderBy('start_at'),
                'devices:id,ambulance_id,device_code,device_type,online',
            ])
            ->findOrFail($id);

        $currentTask = $vehicle->dispatchTasks->first();

        $row = $vehicle->toArray();
        unset($row['organization'], $row['dispatchTasks'], $row['shifts'], $row['devices']);
        unset($row['lastLocationLng'], $row['lastLocationLat'], $row['lastLocatedAt']);

        return array_merge($row, [
            'orgName' => $vehicle->organization?->name,
            'lastLocation' => $this->lastLocation($vehicle),
            'currentTask' => $this->presentTask($currentTask),
            'eventSummary' => $this->presentEvent($currentTask?->event),
            'todayShifts' => $vehicle->shifts->map(fn (AmbulanceShift $shift) => [
                'id' => (string) $shift->id,
                'shiftType' => $shift->shift_type,
                'startAt' => $shift->start_at?->format('Y-m-d H:i:s'),
                'endAt' => $shift->end_at?->format('Y-m-d H:i:s'),
            ])->values()->all(),
            'devices' => $vehicle->devices->map(fn ($device) => [
                'id' => (string) $device->id,
                'deviceCode' => $device->device_code,
                'deviceType' => $device->device_type,
                'online' => (bool) $device->online,
            ])->values()->all(),
        ]);
    }

    private function lastLocation(EmsAmbulance $vehicle): ?array
    {
        if ($vehicle->last_located_at === null) {
            return null;
        }

        return [
            'longitude' => $vehicle->last_location_lng,
            'latitude' => $vehicle->last_location_lat,
            'locatedAt' => $vehicle->last_located_at->format('Y-m-d H:i:s'),
        ];
    }

    private function presentTask(?EmsDispatchTask $task): ?array
    {
        if ($task === null) {
            return null;
        }

        return [
            'id' => (string) $task->id,
            'taskNo' => $task->task_no,
            'status' => $task->status,
            'eventId' => (string) $task->event_id,
            'eventNo' => $task->event?->event_no,
        ];
    }

    private function presentEvent(?EmsEvent $event): ?array
    {
        if ($event === null) {
            return null;
        }

        return [
            'id' => (string) $event->id,
            'eventNo' => $event->event_no,
            'status' => $event->status,
            'riskLevel' => $event->risk_level,
            'chiefComplaint' => $event->chief_complaint,
        ];
    }
}
