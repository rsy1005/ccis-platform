<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\EmergencyDispatch\Patient\PatientVitalsRequest;
use App\Models\ClinVital;
use App\Models\PatPatient;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Support\PageResult;

/**
 * 体征时序查询（GET /api/v1/patients/{patientId}/vitals，接口文档 01 §4.4.8）。
 *
 * 降采样按区间取每个区间最后一个点，避免均值失真；
 * maxPoints 抽稀保尾点；分页默认 200、最大 500。
 */
class PatientVitalsQueryService
{
    /** 降采样区间 → 秒 */
    private const INTERVAL_SECONDS = [
        '1m' => 60,
        '5m' => 300,
        '15m' => 900,
        '30m' => 1800,
        '1h' => 3600,
    ];

    public function list(PatientVitalsRequest $request): array
    {
        $patientId = (int) $request->route('patientId');

        if (! PatPatient::query()->where('id', $patientId)->exists()) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $rows = ClinVital::query()
            ->where('patient_id', $patientId)
            ->when($request->input('recordId') !== null, fn ($q) => $q->where('record_id', $request->input('recordId')))
            ->when($request->input('startTime') !== null, fn ($q) => $q->where('measured_at', '>=', $request->input('startTime')))
            ->when($request->input('endTime') !== null, fn ($q) => $q->where('measured_at', '<=', $request->input('endTime')))
            ->when($request->input('vitalType') !== null, fn ($q) => $this->applyVitalType($q, $request->input('vitalType')))
            ->orderBy('measured_at')
            ->get();

        $interval = $request->input('interval');
        if ($interval !== null) {
            $rows = $this->downsample($rows, self::INTERVAL_SECONDS[$interval]);
        }

        $maxPoints = $request->input('maxPoints') !== null ? (int) $request->input('maxPoints') : null;
        if ($maxPoints !== null && $rows->count() > $maxPoints) {
            $rows = $this->thin($rows, $maxPoints);
        }

        $page = $request->vitalPagination();
        $total = $rows->count();
        $items = $rows
            ->slice(($page['pageNum'] - 1) * $page['pageSize'], $page['pageSize'])
            ->values()
            ->map(fn (ClinVital $vital) => $this->presentItem($vital));

        $paginator = new LengthAwarePaginator($items, $total, $page['pageSize'], $page['pageNum']);

        $data = PageResult::from($paginator);
        $data['interval'] = $interval;
        $data['maxPoints'] = $maxPoints;

        return $data;
    }

    private function applyVitalType($query, string $vitalType)
    {
        return match ($vitalType) {
            'HR' => $query->whereNotNull('hr'),
            'RR' => $query->whereNotNull('rr'),
            'SPO2' => $query->whereNotNull('spo2'),
            'TEMP' => $query->whereNotNull('temp'),
            'NIBP' => $query->where(fn ($q) => $q->whereNotNull('sbp')->orWhereNotNull('dbp')),
            default => $query,
        };
    }

    /**
     * 每个区间保留最后一个点（输入已按时间升序）。
     *
     * @param  \Illuminate\Support\Collection<int, ClinVital>  $rows
     * @return \Illuminate\Support\Collection<int, ClinVital>
     */
    private function downsample(\Illuminate\Support\Collection $rows, int $seconds): \Illuminate\Support\Collection
    {
        $buckets = [];

        foreach ($rows as $row) {
            $bucket = intdiv($row->measured_at->getTimestamp(), $seconds);
            $buckets[$bucket] = $row;
        }

        return collect(array_values($buckets));
    }

    /**
     * 等步长抽稀，保留最后一个点。
     *
     * @param  \Illuminate\Support\Collection<int, ClinVital>  $rows
     * @return \Illuminate\Support\Collection<int, ClinVital>
     */
    private function thin(\Illuminate\Support\Collection $rows, int $maxPoints): \Illuminate\Support\Collection
    {
        $count = $rows->count();
        $step = (int) ceil($count / $maxPoints);
        $values = $rows->values();

        $picked = [];
        for ($i = 0; $i < $count; $i += $step) {
            $picked[] = $values[$i];
        }

        if (end($picked) !== $values[$count - 1]) {
            $picked[] = $values[$count - 1];
        }

        return collect($picked);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentItem(ClinVital $vital): array
    {
        return [
            'id' => (string) $vital->id,
            'measuredAt' => $vital->measured_at?->format('Y-m-d H:i:s'),
            'hr' => $vital->hr,
            'rr' => $vital->rr,
            'spo2' => $vital->spo2,
            'temp' => $vital->temp !== null ? (float) $vital->temp : null,
            'sbp' => $vital->sbp,
            'dbp' => $vital->dbp,
            'consciousness' => $vital->consciousness,
            'oxygenTherapy' => $vital->oxygen_therapy !== null ? (bool) $vital->oxygen_therapy : null,
            'source' => $vital->source,
            'sourceSystem' => $vital->source_system,
        ];
    }
}
