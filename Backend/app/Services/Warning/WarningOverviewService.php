<?php

namespace App\Services\Warning;

use App\Enums\WarningAction;
use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Http\Requests\Warning\WarningOverviewRequest;
use App\Models\BedAdmission;
use App\Models\OrgDepartment;
use App\Models\WrnWarning;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 预警总览（接口文档 02 §4.1.1）。
 *
 * 唯一聚合接口，只返回统计结果、不返回台账：
 * kpis（含环比）、按日趋势、科室分布、筛查统计、处置闭环漏斗。
 */
class WarningOverviewService
{
    public function __construct(private readonly WarningPeriodResolver $periodResolver) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(WarningOverviewRequest $request): array
    {
        $period = $this->periodResolver->resolve(
            $request->input('period'),
            $request->input('startDate'),
            $request->input('endDate'),
        );
        $orgId = $request->input('orgId');
        $deptId = $request->input('deptId');
        $severity = $request->input('severity');

        $current = $this->window($orgId, $deptId, $severity, $period->start, $period->end);
        $previous = $this->window($orgId, $deptId, $severity, $period->previousStart, $period->previousEnd);
        $currentNoSeverity = $this->window($orgId, $deptId, null, $period->start, $period->end);

        return [
            'periodLabel' => $period->label,
            'kpis' => $this->kpis($current, $previous),
            'trend' => $this->trend($current, $period),
            'departmentDistribution' => $this->departmentDistribution($current),
            'screening' => $this->screening($currentNoSeverity, $current, $orgId, $deptId),
            'closureFunnel' => $this->closureFunnel($current, $orgId, $deptId, $severity, $period),
            'updatedAt' => $this->updatedAt($orgId, $deptId),
        ];
    }

    /**
     * 统计窗口：机构/科室/严重程度 + 触发时间区间。
     */
    private function window(
        ?string $orgId,
        ?string $deptId,
        ?string $severity,
        CarbonImmutable $start,
        CarbonImmutable $end
    ): Builder {
        return WrnWarning::query()
            ->when($orgId !== null, fn (Builder $q) => $q->where('org_id', $orgId))
            ->when($deptId !== null, fn (Builder $q) => $q->where('dept_id', $deptId))
            ->when($severity !== null, fn (Builder $q) => $q->where('severity', $severity))
            ->whereBetween('triggered_at', [$start, $end]);
    }

    /**
     * @return array<string, mixed>
     */
    private function kpis(Builder $current, Builder $previous): array
    {
        $total = (clone $current)->count();
        $critical = (clone $current)->where('severity', WarningSeverity::CRITICAL->value)->count();
        $pending = (clone $current)->where('status', WarningStatus::PENDING->value)->count();
        $handled = (clone $current)->whereIn('status', $this->finishedStatuses())->count();

        $previousTotal = (clone $previous)->count();
        $previousCritical = (clone $previous)->where('severity', WarningSeverity::CRITICAL->value)->count();
        $previousPending = (clone $previous)->where('status', WarningStatus::PENDING->value)->count();
        $previousHandled = (clone $previous)->whereIn('status', $this->finishedStatuses())->count();

        $rate = $this->rate($handled, $total);
        $previousRate = $this->rate($previousHandled, $previousTotal);

        return [
            'total' => $total,
            'critical' => $critical,
            'pending' => $pending,
            'handledRate' => $rate,
            'delta' => [
                'total' => $total - $previousTotal,
                'critical' => $critical - $previousCritical,
                'pending' => $pending - $previousPending,
                'handledRate' => round($rate - $previousRate, 2),
            ],
        ];
    }

    /**
     * 按日趋势：周期内无数据的日期补 0。
     *
     * @return array<int, array<string, mixed>>
     */
    private function trend(Builder $current, WarningPeriod $period): array
    {
        $rows = (clone $current)
            ->selectRaw(
                $this->dateExpression('triggered_at').' AS day, COUNT(*) AS total, '
                .'SUM(CASE WHEN severity = ? THEN 1 ELSE 0 END) AS critical, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS handled',
                [WarningSeverity::CRITICAL->value, WarningStatus::HANDLED->value]
            )
            ->groupBy('day')
            ->get()
            ->keyBy(fn (WrnWarning $row): string => substr((string) $row->getAttribute('day'), 0, 10));

        $trend = [];
        $cursor = $period->start->startOfDay();

        while ($cursor->lessThanOrEqualTo($period->end)) {
            $date = $cursor->toDateString();
            $row = $rows->get($date);

            $trend[] = [
                'date' => $date,
                'total' => (int) ($row?->getAttribute('total') ?? 0),
                'critical' => (int) ($row?->getAttribute('critical') ?? 0),
                'handled' => (int) ($row?->getAttribute('handled') ?? 0),
            ];

            $cursor = $cursor->addDay();
        }

        return $trend;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function departmentDistribution(Builder $current): array
    {
        $rows = (clone $current)
            ->whereNotNull('dept_id')
            ->selectRaw(
                'dept_id, COUNT(*) AS total, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending, '
                .'SUM(CASE WHEN severity = ? THEN 1 ELSE 0 END) AS critical, '
                .'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) AS handled',
                [
                    WarningStatus::PENDING->value,
                    WarningSeverity::CRITICAL->value,
                    WarningStatus::HANDLED->value,
                    WarningStatus::IGNORED->value,
                ]
            )
            ->groupBy('dept_id')
            ->orderByDesc('total')
            ->get();

        $names = OrgDepartment::query()
            ->whereIn('id', $rows->pluck('dept_id')->all())
            ->pluck('name', 'id');

        return $rows->map(function (WrnWarning $row) use ($names): array {
            $total = (int) $row->getAttribute('total');

            return [
                'deptId' => (string) $row->getAttribute('dept_id'),
                'deptName' => $names[$row->getAttribute('dept_id')] ?? null,
                'total' => $total,
                'pending' => (int) $row->getAttribute('pending'),
                'critical' => (int) $row->getAttribute('critical'),
                'handledRate' => $this->rate((int) $row->getAttribute('handled'), $total),
            ];
        })->all();
    }

    /**
     * 筛查统计：在院监测数不含严重程度筛选，命中/确认按当前筛选条件。
     *
     * @return array<string, mixed>
     */
    private function screening(Builder $currentNoSeverity, Builder $current, ?string $orgId, ?string $deptId): array
    {
        $monitored = BedAdmission::query()
            ->where('status', 'ACTIVE')
            ->when($orgId !== null, fn (Builder $q) => $q->where('org_id', $orgId))
            ->when($deptId !== null, fn (Builder $q) => $q->where('dept_id', $deptId))
            ->count();

        $confirmed = (clone $current)
            ->whereIn('status', [
                WarningStatus::PROCESSING->value,
                WarningStatus::HANDLED->value,
                WarningStatus::IGNORED->value,
            ])
            ->count();

        $hits = (clone $current)
            ->selectRaw('category, COUNT(*) AS total')
            ->groupBy('category')
            ->get();

        $counts = [];
        foreach ($hits as $hit) {
            $counts[$hit->category?->value ?? (string) $hit->getAttribute('category')] = (int) $hit->getAttribute('total');
        }

        $categoryHits = [];
        foreach (WarningCategory::cases() as $category) {
            $count = (int) ($counts[$category->value] ?? 0);
            if ($count > 0) {
                $categoryHits[] = ['category' => $category->value, 'count' => $count];
            }
        }

        return [
            'monitoredCount' => $monitored,
            'triggeredCount' => (clone $currentNoSeverity)->count(),
            'confirmedCount' => $confirmed,
            'categoryHits' => $categoryHits,
        ];
    }

    /**
     * 处置闭环漏斗：确认数取周期内时间线中 ACKNOWLEDGE 的去重预警数。
     *
     * @return array<string, int>
     */
    private function closureFunnel(
        Builder $current,
        ?string $orgId,
        ?string $deptId,
        ?string $severity,
        WarningPeriod $period
    ): array {
        $acknowledged = DB::table('biz_timeline as t')
            ->join('wrn_warning as w', 'w.id', '=', 't.owner_id')
            ->whereNull('w.deleted_at')
            ->where('t.owner_type', 'WARNING')
            ->where('t.action', WarningAction::ACKNOWLEDGE->value)
            ->whereBetween('w.triggered_at', [$period->start, $period->end])
            ->whereBetween('t.occurred_at', [$period->start, $period->end])
            ->when($orgId !== null, fn ($q) => $q->where('w.org_id', $orgId))
            ->when($deptId !== null, fn ($q) => $q->where('w.dept_id', $deptId))
            ->when($severity !== null, fn ($q) => $q->where('w.severity', $severity))
            ->distinct()
            ->count('t.owner_id');

        return [
            'triggered' => (clone $current)->count(),
            'acknowledged' => (int) $acknowledged,
            'processing' => (clone $current)->where('status', WarningStatus::PROCESSING->value)->count(),
            'closed' => (clone $current)->where('status', WarningStatus::HANDLED->value)->count(),
        ];
    }

    /**
     * 数据更新时间：取范围内最后一次变更；无数据时取当前时间。
     */
    private function updatedAt(?string $orgId, ?string $deptId): string
    {
        $max = WrnWarning::query()
            ->when($orgId !== null, fn (Builder $q) => $q->where('org_id', $orgId))
            ->when($deptId !== null, fn (Builder $q) => $q->where('dept_id', $deptId))
            ->max('updated_at');

        return Carbon::parse($max ?? now())->format('Y-m-d H:i:s');
    }

    /**
     * 按日分组的日期表达式：PostgreSQL 用 CAST，SQLite 用 DATE()。
     */
    private function dateExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'pgsql'
            ? 'CAST('.$column.' AS DATE)'
            : 'DATE('.$column.')';
    }

    /**
     * 处置完成率（0~1，保留两位）。
     */
    private function rate(int $handled, int $total): float
    {
        return $total === 0 ? 0.0 : round($handled / $total, 2);
    }

    /**
     * 计入「已处置」的状态：闭环 + 忽略。
     *
     * @return array<int, string>
     */
    private function finishedStatuses(): array
    {
        return [WarningStatus::HANDLED->value, WarningStatus::IGNORED->value];
    }
}
