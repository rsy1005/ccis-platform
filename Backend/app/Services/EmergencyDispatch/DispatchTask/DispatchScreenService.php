<?php

namespace App\Services\EmergencyDispatch\DispatchTask;

use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\Ems\EventStatus;
use App\Enums\Ems\SyncStatus;
use App\Models\EmsAmbulance;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;
use App\Services\EmergencyDispatch\Support\AmbulanceAvailabilityService;
use Illuminate\Support\Carbon;

/**
 * 实时调度大屏轮询（GET /api/v1/dispatch/screen）。
 *
 * 聚合在途事件、车辆实时状态与 120 同步状态；
 * 同步时间超过 5 分钟未更新时标记 STALE，便于值班判断数据新鲜度。
 */
class DispatchScreenService
{
    /** 大屏展示的在途事件状态 */
    private const IN_TRANSIT_STATUSES = [
        EventStatus::DISPATCHED,
        EventStatus::ON_SCENE,
        EventStatus::TRANSPORTING,
    ];

    public function __construct(private readonly AmbulanceAvailabilityService $availability) {}

    /**
     * @return array<string, mixed>
     */
    public function screen(): array
    {
        [$syncedAt, $syncStatus] = $this->latestSync();

        return [
            'serverTime' => now()->format('Y-m-d H:i:s'),
            'syncedAt' => $syncedAt?->format('Y-m-d H:i:s'),
            'syncStatus' => $syncStatus->apiLabel(),
            'kpis' => [
                'inTransitCount' => EmsEvent::query()->whereIn('status', $this->statusValues())->count(),
                'availableVehicleCount' => $this->availability->availableCount(),
                'pendingTaskCount' => EmsDispatchTask::query()
                    ->where('status', DispatchTaskStatus::PENDING->value)
                    ->count(),
            ],
            'inTransitEvents' => $this->inTransitEvents(),
            'vehicles' => $this->vehicles(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function statusValues(): array
    {
        return array_map(fn (EventStatus $status): string => $status->value, self::IN_TRANSIT_STATUSES);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function inTransitEvents(): array
    {
        return EmsEvent::query()
            ->with(['patient:id,name', 'latestDispatchTask.ambulance'])
            ->whereIn('status', $this->statusValues())
            ->orderByDesc('call_time')
            ->get()
            ->map(function (EmsEvent $event): array {
                $task = $event->latestDispatchTask;
                $ambulance = $task?->ambulance;

                return [
                    'eventId' => (string) $event->id,
                    'eventNo' => $event->event_no,
                    'status' => $event->status,
                    'riskLevel' => $event->risk_level,
                    'patientName' => $event->patient?->name,
                    'address' => $event->address ?? $task?->address,
                    'vehicleCode' => $ambulance?->vehicle_code,
                    'plateNo' => $ambulance?->plate_no,
                    'etaMinutes' => $this->etaMinutes($event),
                    'lastLocatedAt' => $ambulance?->last_located_at?->format('Y-m-d H:i:s'),
                ];
            })
            ->all();
    }

    private function etaMinutes(EmsEvent $event): ?int
    {
        if ($event->expected_arrival_at === null) {
            return null;
        }

        $seconds = $event->expected_arrival_at->getTimestamp() - now()->getTimestamp();

        return max(0, (int) ceil($seconds / 60));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function vehicles(): array
    {
        return EmsAmbulance::query()
            ->orderBy('vehicle_code')
            ->get()
            ->map(fn (EmsAmbulance $ambulance): array => [
                'vehicleId' => (string) $ambulance->id,
                'vehicleCode' => $ambulance->vehicle_code,
                'plateNo' => $ambulance->plate_no,
                'status' => $ambulance->status,
                'online' => (bool) $ambulance->online,
                'longitude' => $ambulance->last_location_lng,
                'latitude' => $ambulance->last_location_lat,
                'locatedAt' => $ambulance->last_located_at?->format('Y-m-d H:i:s'),
            ])
            ->all();
    }

    /**
     * 取任务/事件中最近一次 120 同步记录。
     *
     * @return array{0: ?Carbon, 1: SyncStatus}
     */
    private function latestSync(): array
    {
        $records = collect([
            EmsDispatchTask::query()->whereNotNull('synced_at')->orderByDesc('synced_at')->first(['synced_at', 'sync_status']),
            EmsEvent::query()->whereNotNull('synced_at')->orderByDesc('synced_at')->first(['synced_at', 'sync_status']),
        ])->filter();

        $latest = $records->sortByDesc(fn ($model) => $model->synced_at->getTimestamp())->first();

        if ($latest === null) {
            return [null, SyncStatus::NONE];
        }

        $status = SyncStatus::tryFrom((string) $latest->sync_status) ?? SyncStatus::NONE;

        if ($status->isStaleAt($latest->synced_at)) {
            $status = SyncStatus::STALE;
        }

        return [$latest->synced_at, $status];
    }
}
