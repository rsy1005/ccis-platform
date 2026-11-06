<?php

namespace App\Services\Vehicle;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\Vehicle\VehicleTrackRequest;
use App\Models\VehicleTrack;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 车辆轨迹查询回放（接口文档 01 §4.5.4）。
 *
 * 只读；限制最大时间跨度与最大点数，服务端降采样后分页，避免一次返回全量。
 */
class VehicleTrackQueryService
{
    /** 轨迹回放最大时间跨度（秒）：24 小时。 */
    public const MAX_RANGE_SECONDS = 86400;

    public function __construct(
        private readonly SimHubTrackBackfillService $simHubBackfill,
        private readonly SimHubVehicleContextResolver $vehicles,
    ) {}

    public function replay(VehicleTrackRequest $request): array
    {
        $vehicle = $this->vehicles->vehicle($request->validated('id'));

        $page = $request->paginationData();
        $maxPoints = min(1000, max(1, (int) ($request->input('maxPoints') ?? 500)));

        [$startTime, $endTime] = $this->resolveRange($request);

        $points = $this->loadPoints($vehicle->id, $startTime, $endTime);

        if ($points->isEmpty()) {
            // 本地查询窗口内无轨迹：回源 SimHub 拉取并落 ems_vehicle_track 后重新读取
            $this->simHubBackfill->backfill($vehicle, $startTime, $endTime, $maxPoints);
            $points = $this->loadPoints($vehicle->id, $startTime, $endTime);
        }

        $downsampled = $this->downsample($points, $maxPoints);

        $offset = ($page['pageNum'] - 1) * $page['pageSize'];
        $pageItems = array_slice($downsampled, $offset, $page['pageSize']);

        return [
            'pageNum' => $page['pageNum'],
            'pageSize' => $page['pageSize'],
            'total' => count($downsampled),
            'vehicleId' => (string) $vehicle->id,
            'vehicleCode' => $vehicle->vehicle_code,
            'startTime' => $startTime->format('Y-m-d H:i:s'),
            'endTime' => $endTime->format('Y-m-d H:i:s'),
            'maxPoints' => $maxPoints,
            'latestLocation' => $this->presentLocation($points->last()),
            'list' => array_map(fn (VehicleTrack $point) => $this->presentPoint($point), $pageItems),
        ];
    }

    /**
     * @return Collection<int, VehicleTrack>
     */
    private function loadPoints(int $ambulanceId, Carbon $startTime, Carbon $endTime): Collection
    {
        return VehicleTrack::query()
            ->select([
                'id', 'task_id', 'located_at', 'longitude', 'latitude',
                'speed', 'direction', 'accuracy', 'source',
            ])
            ->where('ambulance_id', $ambulanceId)
            ->whereBetween('located_at', [$startTime, $endTime])
            ->orderBy('located_at')
            ->get();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(VehicleTrackRequest $request): array
    {
        $endTime = $request->input('endTime')
            ? Carbon::parse($request->input('endTime'))
            : now();
        $startTime = $request->input('startTime')
            ? Carbon::parse($request->input('startTime'))
            : $endTime->copy()->subDay();

        if ($startTime->gt($endTime)) {
            throw new BusinessException('开始时间不能晚于结束时间', ResponseCode::PARAM_ERROR, null, 422);
        }

        if ($endTime->diffInSeconds($startTime) > self::MAX_RANGE_SECONDS) {
            throw new BusinessException('时间区间过大，请缩短查询范围', ResponseCode::PARAM_ERROR, null, 422);
        }

        return [$startTime, $endTime];
    }

    /**
     * 服务端降采样：超过 maxPoints 时按步长均匀抽取，首尾必含。
     *
     * @param  Collection<int, VehicleTrack>  $points
     * @return array<int, VehicleTrack>
     */
    private function downsample(Collection $points, int $maxPoints): array
    {
        $count = $points->count();

        if ($count <= $maxPoints) {
            return $points->all();
        }

        $step = ($count - 1) / ($maxPoints - 1);
        $result = [];

        for ($i = 0; $i < $maxPoints; $i++) {
            $result[] = $points[(int) round($i * $step)];
        }

        return $result;
    }

    private function presentLocation(?VehicleTrack $point): ?array
    {
        if ($point === null) {
            return null;
        }

        return [
            'longitude' => $point->longitude,
            'latitude' => $point->latitude,
            'locatedAt' => $point->located_at->format('Y-m-d H:i:s'),
        ];
    }

    private function presentPoint(VehicleTrack $point): array
    {
        return [
            'id' => (string) $point->id,
            'taskId' => $point->task_id ? (string) $point->task_id : null,
            'locatedAt' => $point->located_at->format('Y-m-d H:i:s'),
            'longitude' => $point->longitude,
            'latitude' => $point->latitude,
            'speed' => $point->speed,
            'direction' => $point->direction,
            'accuracy' => $point->accuracy,
            'source' => $point->source,
        ];
    }
}
