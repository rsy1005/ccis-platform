<?php

namespace App\Services\GrassrootsMonitor;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\GrassrootsMonitor\GrassrootsMonitorAdmissionVitalsTimelineRequest;
use App\Models\BedAdmission;
use App\Models\ClinVital;
use Illuminate\Support\Carbon;

/**
 * 体征时序查询服务（接口文档 02 §4.6.5）。
 *
 * 口径：
 * - 时间窗二选一：startAt/endAt 显式区间，或 hours 回看（默认 24，上限 72）；
 * - 服务端按 interval（5m/1h）分桶降采样：桶内取最后一条记录（该桶末状态）；
 * - 桶数超过 maxPoints 时等步长抽稀，保持时间升序，不返回全部原始点；
 * - nibp 由 clin_vital 的 sbp/dbp 拼为 "收缩压/舒张压"；
 * - 实时波形走 WebSocket / 流媒体，本接口不承载。
 */
class GrassrootsMonitorVitalsTimelineService
{
    /**
     * @return array<string, mixed>
     */
    public function timeline(string $admissionId, GrassrootsMonitorAdmissionVitalsTimelineRequest $request): array
    {
        $admission = BedAdmission::query()->whereKey($admissionId)->first(['id']);

        if ($admission === null) {
            // 构造器默认 httpStatus=400，数据不存在需显式传 404 映射
            throw new BusinessException('住院记录不存在', ResponseCode::DATA_NOT_FOUND, null, ResponseCode::DATA_NOT_FOUND->httpStatus());
        }

        $metrics = $request->metricList();
        $interval = (string) $request->input('interval', '5m');
        $maxPoints = (int) $request->input('maxPoints', GrassrootsMonitorAdmissionVitalsTimelineRequest::DEFAULT_MAX_POINTS);

        [$start, $end] = $this->window($request);

        $points = $this->downsample(
            $this->records((int) $admission->id, $start, $end),
            $interval,
            $maxPoints,
            $metrics,
        );

        return [
            'admissionId' => (string) $admission->id,
            'metrics' => $metrics,
            'interval' => $interval,
            'startAt' => $start->format('Y-m-d H:i:s'),
            'endAt' => $end->format('Y-m-d H:i:s'),
            'pointCount' => count($points),
            'points' => $points,
        ];
    }

    /**
     * 时间窗解析：显式区间优先，缺省 hours 回看（终点为当前时间）。
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function window(GrassrootsMonitorAdmissionVitalsTimelineRequest $request): array
    {
        if ($request->filled('startAt') || $request->filled('endAt')) {
            $start = Carbon::createFromFormat('Y-m-d H:i:s', (string) $request->input('startAt', now()->subDay()->format('Y-m-d H:i:s')));
            $end = Carbon::createFromFormat('Y-m-d H:i:s', (string) $request->input('endAt', now()->format('Y-m-d H:i:s')));

            return [$start, $end];
        }

        $hours = (int) ($request->input('hours') ?? GrassrootsMonitorAdmissionVitalsTimelineRequest::DEFAULT_HOURS);

        return [Carbon::now()->subHours($hours), Carbon::now()];
    }

    /**
     * 窗口内的原始体征记录，按时间升序。
     *
     * @return \Illuminate\Support\Collection<int, ClinVital>
     */
    private function records(int $admissionId, Carbon $start, Carbon $end): \Illuminate\Support\Collection
    {
        // NEWS 不在 clin_vital 上：经 clin_news_score.vital_id 关联取最近一次评分
        return ClinVital::query()
            ->where('clin_vital.admission_id', $admissionId)
            ->whereBetween('clin_vital.measured_at', [$start, $end])
            ->orderBy('clin_vital.measured_at')
            ->orderBy('clin_vital.id')
            ->selectRaw(implode(' ', [
                'clin_vital.id, clin_vital.measured_at, clin_vital.hr, clin_vital.rr, clin_vital.spo2,',
                'clin_vital.temp, clin_vital.sbp, clin_vital.dbp,',
                '(select cns.total_score from clin_news_score cns where cns.vital_id = clin_vital.id',
                ' order by cns.calculated_at desc, cns.id desc limit 1) as news',
            ]))
            ->get();
    }

    /**
     * 分桶降采样 + 抽稀：桶内取最后一条，超限等步长抽稀，时间升序。
     *
     * @param  \Illuminate\Support\Collection<int, ClinVital>  $records
     * @param  array<int, string>  $metrics
     * @return array<int, array<string, mixed>>
     */
    private function downsample(\Illuminate\Support\Collection $records, string $interval, int $maxPoints, array $metrics): array
    {
        $buckets = [];

        foreach ($records as $record) {
            $bucketStart = $this->bucketStart(Carbon::parse($record->measured_at), $interval);
            $key = $bucketStart->format('YmdHis');

            // 同桶多条时后到的覆盖先到的（桶末状态）
            $buckets[$key] = ['time' => $bucketStart, 'record' => $record];
        }

        ksort($buckets);

        $points = array_map(fn (array $bucket): array => $this->point($bucket['time'], $bucket['record'], $metrics), array_values($buckets));

        return $this->thin($points, $maxPoints);
    }

    /**
     * 桶起始时间：按 interval 向下取整（5m / 1h）。
     */
    private function bucketStart(Carbon $time, string $interval): Carbon
    {
        $bucket = $time->copy()->startOfMinute();

        return $interval === '1h'
            ? $bucket->startOfHour()
            : $bucket->subMinutes($bucket->minute % 5);
    }

    /**
     * 单个数据点：只带请求的指标，nibp 由 sbp/dbp 拼接。
     *
     * @param  array<int, string>  $metrics
     * @return array<string, mixed>
     */
    private function point(Carbon $time, ClinVital $record, array $metrics): array
    {
        $values = [
            'hr' => $record->hr !== null ? (int) $record->hr : null,
            'spo2' => $record->spo2 !== null ? (int) $record->spo2 : null,
            'rr' => $record->rr !== null ? (int) $record->rr : null,
            'temp' => $record->temp !== null ? (float) $record->temp : null,
            'nibp' => $record->sbp !== null && $record->dbp !== null ? $record->sbp.'/'.$record->dbp : null,
            'news' => $record->news,
        ];

        return array_merge(['time' => $time->format('Y-m-d H:i:s')], array_intersect_key($values, array_flip($metrics)));
    }

    /**
     * 超过 maxPoints 时等距抽稀（首尾必保，点数不超过 maxPoints）。
     *
     * @param  array<int, array<string, mixed>>  $points
     * @return array<int, array<string, mixed>>
     */
    private function thin(array $points, int $maxPoints): array
    {
        $count = count($points);

        if ($count <= $maxPoints) {
            return $points;
        }

        $kept = [];
        $lastIndex = -1;

        for ($k = 0; $k < $maxPoints; $k++) {
            $index = (int) round($k * ($count - 1) / ($maxPoints - 1));

            // 四舍五入取点必须严格递增，重合时顺延到下一个未保留的点
            if ($index <= $lastIndex) {
                $index = $lastIndex + 1;
            }

            if ($index >= $count) {
                break;
            }

            $kept[] = $points[$index];
            $lastIndex = $index;
        }

        return $kept;
    }
}
