<?php

namespace App\Services\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\EmsDispatchTask;
use App\Models\VehicleTrack;
use App\Services\Simhub\SimHubClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 轨迹回源（G-02 → ems_vehicle_track，主系统调用模拟器接口文档 §5.4）。
 *
 * 本地查询窗口内无轨迹时按需拉取并落库；按 (ambulance_id, located_at)
 * 幂等去重，已存在不重复插入。GPS 来源映射本地 DEVICE，
 * taskNo 经 ems_dispatch_task.ext_task_no 反查 task_id，查不到置空。
 */
class SimHubTrackBackfillService
{
    public function __construct(
        private readonly SimHubClient $client,
        private readonly SimHubVehicleContextResolver $vehicles,
    ) {}

    /**
     * 拉取并写入查询窗口内的轨迹点，返回实际新增条数。
     */
    public function backfill(EmsAmbulance $vehicle, Carbon $startTime, Carbon $endTime, int $maxPoints): int
    {
        $points = $this->client->track(
            $vehicle->vehicle_code,
            $this->vehicles->deviceCode($vehicle),
            $maxPoints,
        );

        $normalized = collect($points)
            ->map(fn (array $point) => $this->normalizePoint($point))
            ->filter()
            ->filter(fn (array $point) => Carbon::parse($point['located_at'])->betweenIncluded($startTime, $endTime))
            ->unique('located_at')
            ->values();

        if ($normalized->isEmpty()) {
            return 0;
        }

        $taskNos = $normalized->pluck('task_no')->filter()->unique()->values()->all();
        $taskIds = $taskNos === []
            ? collect()
            : EmsDispatchTask::query()->whereIn('ext_task_no', $taskNos)->pluck('id', 'ext_task_no');

        $rows = $normalized->map(function (array $point) use ($vehicle, $taskIds) {
            return [
                'ambulance_id' => $vehicle->id,
                'task_id' => $point['task_no'] === null ? null : $taskIds->get($point['task_no']),
                'located_at' => $point['located_at'],
                'longitude' => $point['longitude'],
                'latitude' => $point['latitude'],
                'speed' => $point['speed'],
                'direction' => $point['direction'],
                'accuracy' => $point['accuracy'],
                'source' => 'DEVICE',
            ];
        })->all();

        return DB::transaction(function () use ($vehicle, $rows) {
            $locatedAts = array_column($rows, 'located_at');

            $existing = VehicleTrack::query()
                ->where('ambulance_id', $vehicle->id)
                ->whereIn('located_at', $locatedAts)
                ->pluck('located_at')
                ->map(fn ($locatedAt) => Carbon::parse($locatedAt)->format('Y-m-d H:i:s'))
                ->all();

            $toInsert = array_values(array_filter(
                $rows,
                fn (array $row) => ! in_array($row['located_at'], $existing, true),
            ));

            if ($toInsert === []) {
                return 0;
            }

            $now = now();

            VehicleTrack::insert(array_map(
                fn (array $row) => $row + ['created_at' => $now],
                $toInsert,
            ));

            Log::channel('business')->info('模拟器轨迹已回源落库', [
                'vehicle_id' => (string) $vehicle->id,
                'vehicle_code' => $vehicle->vehicle_code,
                'inserted' => count($toInsert),
            ]);

            return count($toInsert);
        });
    }

    /**
     * @param  array<string, mixed>  $point
     * @return array<string, mixed>|null
     */
    private function normalizePoint(array $point): ?array
    {
        $locatedAt = trim((string) ($point['locatedAt'] ?? ''));
        $longitude = $point['longitude'] ?? null;
        $latitude = $point['latitude'] ?? null;

        if ($locatedAt === '' || ! is_numeric($longitude) || ! is_numeric($latitude)) {
            return null;
        }

        $taskNo = trim((string) ($point['taskNo'] ?? ''));

        return [
            'task_no' => $taskNo === '' ? null : $taskNo,
            'located_at' => Carbon::parse($locatedAt)->format('Y-m-d H:i:s'),
            'longitude' => (float) $longitude,
            'latitude' => (float) $latitude,
            'speed' => $point['speed'] ?? null,
            'direction' => isset($point['direction']) ? (int) $point['direction'] : null,
            'accuracy' => $point['accuracy'] ?? null,
        ];
    }
}
