<?php

namespace App\Services\Quality;

use App\Models\QualityIssue;
use App\Models\QualityRuleRun;
use App\Services\Quality\Support\IssueTimeRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * 质控统计服务（接口文档 06 §4.4）。
 *
 * 口径（文档特别说明）：
 * - 整改完成率 =（RESOLVED + CLOSED）/ 时间范围内问题总数 × 100，四舍五入取整；
 * - 平均整改时长 = 最近一次 CLOSE/PROCESS 日志时间 - 创建时间（分钟，取整）；
 * - 超期 = 未关闭且 deadline 早于今天；
 * - 规则命中数 = quality_rule_runs 中 matched=1 的执行次数。
 */
class StatisticsService
{
    public function __construct(
        private readonly RuleMetricRegistry $registry,
    ) {}

    /**
     * 4.4.1 总览指标卡。
     *
     * @param  array{start: string, end: string}  $range
     * @return array<string, mixed>
     */
    public function overview(array $range): array
    {
        $base = $this->rangeQuery($range);
        $total = (int) $base->count();
        $resolved = (int) (clone $base)->whereIn('status', [QualityIssue::STATUS_RESOLVED, QualityIssue::STATUS_CLOSED])->count();

        $avgMinutes = $this->avgResolveMinutes($range);

        return [
            'totalIssues' => $total,
            'openIssues' => (int) (clone $base)->whereIn('status', [
                QualityIssue::STATUS_PENDING,
                QualityIssue::STATUS_PROCESSING,
            ])->count(),
            'resolvedIssues' => $resolved,
            'resolvedRatio' => $total === 0 ? 0 : (int) round($resolved / $total * 100, 0, PHP_ROUND_HALF_UP),
            'overdueIssues' => (int) (clone $base)
                ->whereIn('status', [QualityIssue::STATUS_PENDING, QualityIssue::STATUS_PROCESSING])
                ->whereNotNull('deadline')
                ->whereDate('deadline', '<', today())
                ->count(),
            'ruleTriggered' => (int) (clone $base)->where('source', QualityIssue::SOURCE_RULE)->count(),
            'avgResolveMinutes' => $avgMinutes,
            'ruleMatchCount' => (int) QualityRuleRun::query()
                ->where('matched', 1)
                ->whereBetween('created_at', [$range['start'].' 00:00:00', $range['end'].' 23:59:59'])
                ->count(),
        ];
    }

    /**
     * 4.4.2 科室维度统计（按问题数倒序）。
     *
     * @param  array{start: string, end: string}  $range
     * @return array<int, array<string, mixed>>
     */
    public function departments(array $range): array
    {
        $rows = (clone $this->rangeQuery($range))
            ->select('dept', DB::raw('count(*) as total'))
            ->selectRaw("sum(case when status in ('RESOLVED','CLOSED') then 1 else 0 end) as resolved")
            ->selectRaw("sum(case when status in ('PENDING','PROCESSING') and deadline is not null and deadline < current_date then 1 else 0 end) as overdue")
            ->groupBy('dept')
            ->orderByDesc('total')
            ->limit(20)
            ->get();

        return $rows->map(fn ($row) => [
            'dept' => $row->dept ?? '未分配',
            'totalIssues' => (int) $row->total,
            'resolvedIssues' => (int) $row->resolved,
            'overdueIssues' => (int) $row->overdue,
            'resolvedRatio' => (int) $row->total === 0
                ? 0
                : (int) round($row->resolved / $row->total * 100, 0, PHP_ROUND_HALF_UP),
        ])->all();
    }

    /**
     * 4.4.3 医生（责任人）维度统计，分页。
     *
     * @param  array{start: string, end: string}  $range
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function doctors(array $range, array $filters, int $pageNum, int $pageSize): array
    {
        $query = $this->rangeQuery($range)
            ->whereNotNull('handler')
            ->where('handler', '!=', '');

        if (! empty($filters['dept'])) {
            $query->where('dept', 'like', '%'.$filters['dept'].'%');
        }

        if (! empty($filters['keyword'])) {
            $query->where('handler', 'like', '%'.$filters['keyword'].'%');
        }

        $rows = (clone $query)
            ->select('handler', DB::raw('count(*) as total'))
            ->selectRaw("sum(case when status in ('RESOLVED','CLOSED') then 1 else 0 end) as resolved")
            ->selectRaw("sum(case when status in ('PENDING','PROCESSING') and deadline is not null and deadline < current_date then 1 else 0 end) as overdue")
            ->groupBy('handler')
            ->orderByDesc('total')
            ->paginate($pageSize, ['handler'], 'page', $pageNum);

        return [
            'pageNum' => (int) $rows->currentPage(),
            'pageSize' => (int) $rows->perPage(),
            'total' => (int) $rows->total(),
            'list' => collect($rows->items())->map(fn ($row) => [
                'handler' => $row->handler,
                'totalIssues' => (int) $row->total,
                'resolvedIssues' => (int) $row->resolved,
                'overdueIssues' => (int) $row->overdue,
                'resolvedRatio' => (int) $row->total === 0
                    ? 0
                    : (int) round($row->resolved / $row->total * 100, 0, PHP_ROUND_HALF_UP),
            ])->all(),
        ];
    }

    /**
     * 4.4.4 导出源数据（CSV 由 Controller 流式输出）。
     *
     * @param  array{start: string, end: string}  $range
     * @return array<int, array<int, string>>
     */
    public function exportRows(array $range): array
    {
        $header = ['问题编号', '标题', '科室', '状态', '来源', '责任人', '截止日期', '登记时间'];

        $rows = $this->rangeQuery($range)
            ->orderByDesc('created_at')
            ->limit(2000)
            ->get([
                'issue_no', 'title', 'dept', 'status', 'source', 'handler', 'deadline', 'created_at',
            ])
            ->map(fn (QualityIssue $row) => [
                $row->issue_no,
                $row->title,
                $row->dept ?? '未分配',
                $row->status,
                $row->source,
                $row->handler ?? '',
                $row->deadline?->format('Y-m-d') ?? '',
                optional($row->created_at)->format('Y-m-d H:i:s'),
            ])
            ->all();

        return [$header, ...$rows];
    }

    /**
     * 时间范围过滤（created_at 落范围），供各聚合共用。
     *
     * @param  array{start: string, end: string}  $range
     * @return Builder<QualityIssue>
     */
    private function rangeQuery(array $range): Builder
    {
        return IssueTimeRange::apply(
            QualityIssue::query(),
            $range['start'],
            $range['end']
        );
    }

    /**
     * 平均整改时长（分钟）：取每条问题最近一次 PROCESS/CLOSE 日志与创建时间差值的中位数均值口径简化为均值。
     *
     * @param  array{start: string, end: string}  $range
     */
    private function avgResolveMinutes(array $range): ?int
    {
        $minutes = DB::table('quality_issue_logs as l')
            ->join('quality_issues as i', 'i.id', '=', 'l.issue_id')
            ->whereIn('l.action', ['PROCESS', 'CLOSE'])
            ->whereNull('i.deleted_at')
            ->whereBetween('i.created_at', [$range['start'].' 00:00:00', $range['end'].' 23:59:59'])
            ->selectRaw("avg(extract(epoch from (l.created_at - i.created_at)) / 60) as avg_minutes")
            ->value('avg_minutes');

        return $minutes === null ? null : (int) round((float) $minutes);
    }
}
