<?php

namespace App\Services\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\VehicleTrack;
use App\Support\Serialization\NameConverter;
use Illuminate\Support\Facades\DB;

/**
 * 车辆轨迹上报（接口文档 01 §4.5.5，内部接口）。
 *
 * 车载设备接入：批量写入、按 (ambulance_id, located_at) 幂等去重，
 * 并同步刷新车辆在线状态与最新定位。不对前端开放。
 */
class VehicleTrackIngestService
{
    /** 轨迹来源缺省值：车载设备。 */
    public const DEFAULT_SOURCE = 'DEVICE';

    /**
     * @param  array<int, array<string, mixed>>  $points
     * @return array<string, mixed>
     */
    public function report(string $vehicleId, array $points): array
    {
        $vehicle = EmsAmbulance::query()->findOrFail($vehicleId);

        $normalized = collect($points)
            ->map(fn (array $point) => $this->normalizePoint($point))
            ->values();

        $latest = $normalized->last();

        $saved = 0;
        $duplicated = 0;

        DB::transaction(function () use ($vehicle, $normalized, $latest, &$saved, &$duplicated) {
            $unique = $normalized->unique('located_at')->values();
            $duplicated += $normalized->count() - $unique->count();

            $existing = VehicleTrack::query()
                ->where('ambulance_id', $vehicle->id)
                ->whereIn('located_at', $unique->pluck('located_at')->all())
                ->pluck('located_at')
                ->map(fn ($locatedAt) => $locatedAt->format('Y-m-d H:i:s'))
                ->all();

            $toInsert = $unique
                ->reject(fn (array $point) => in_array($point['located_at'], $existing, true))
                ->values();
            $duplicated += $unique->count() - $toInsert->count();

            if ($toInsert->isNotEmpty()) {
                $now = now();

                VehicleTrack::insert($toInsert->map(fn (array $point) => array_merge($point, [
                    'ambulance_id' => $vehicle->id,
                    'created_at' => $now,
                ]))->all());

                $saved = $toInsert->count();
            }

            if ($latest !== null) {
                $vehicle->forceFill([
                    'online' => true,
                    'last_location_lng' => $latest['longitude'],
                    'last_location_lat' => $latest['latitude'],
                    'last_located_at' => $latest['located_at'],
                ])->save();
            }
        });

        return [
            'vehicleId' => (string) $vehicle->id,
            'vehicleCode' => $vehicle->vehicle_code,
            'accepted' => count($points),
            'saved' => $saved,
            'duplicated' => $duplicated,
            'online' => true,
            'lastLocatedAt' => $latest['located_at'] ?? $vehicle->last_located_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param  array<string, mixed>  $point
     * @return array<string, mixed>
     */
    private function normalizePoint(array $point): array
    {
        $normalized = NameConverter::snakeizeKeys($point);

        return [
            'task_id' => $normalized['task_id'] ?? null,
            'located_at' => $normalized['located_at'],
            'longitude' => (float) $normalized['longitude'],
            'latitude' => (float) $normalized['latitude'],
            'speed' => $normalized['speed'] ?? null,
            'direction' => $normalized['direction'] ?? null,
            'accuracy' => $normalized['accuracy'] ?? null,
            'source' => $normalized['source'] ?? self::DEFAULT_SOURCE,
        ];
    }
}
