<?php

namespace App\Services\Quality;

use App\Models\QualityIssue;
use App\Models\QualityStandard;
use Illuminate\Database\Eloquent\Builder;

/**
 * 质控指标注册表（接口文档 06 §4.3）。
 *
 * 规则条件表达式的 metric 取值必须来自本注册表；指标值统一由
 * metricValue() 基于 quality_issues / quality_standards 实时计算，
 * 保证试跑与正式执行、统计接口三者口径一致。
 */
class RuleMetricRegistry
{
    /**
     * @var array<string, array{label: string, unit: string}>
     */
    private const METRICS = [
        'total_issue_count' => ['label' => '质控问题总数', 'unit' => '个'],
        'open_issue_count' => ['label' => '未关闭问题数（待处理+整改中）', 'unit' => '个'],
        'overdue_issue_count' => ['label' => '整改超期问题数', 'unit' => '个'],
        'resolved_ratio' => ['label' => '整改完成率（%）', 'unit' => '%'],
        'rule_triggered_issue_count' => ['label' => '规则触发问题数', 'unit' => '个'],
        'standard_count' => ['label' => '质控标准总数', 'unit' => '条'],
        'disabled_standard_count' => ['label' => '停用标准数', 'unit' => '条'],
    ];

    /**
     * @return array<string, array{label: string, unit: string}>
     */
    public function all(): array
    {
        return self::METRICS;
    }

    /**
     * 指标编码是否合法。
     */
    public function has(string $metric): bool
    {
        return isset(self::METRICS[$metric]);
    }

    /**
     * 指标展示名（非法指标返回原值）。
     */
    public function label(string $metric): string
    {
        return self::METRICS[$metric]['label'] ?? $metric;
    }

    /**
     * 实时计算指标值。
     */
    public function metricValue(string $metric): float
    {
        $openStatuses = [QualityIssue::STATUS_PENDING, QualityIssue::STATUS_PROCESSING];

        return match ($metric) {
            'total_issue_count' => (float) QualityIssue::count(),
            'open_issue_count' => (float) QualityIssue::whereIn('status', $openStatuses)->count(),
            'overdue_issue_count' => (float) QualityIssue::whereIn('status', $openStatuses)
                ->whereNotNull('deadline')
                ->whereDate('deadline', '<', today())
                ->count(),
            'resolved_ratio' => $this->resolvedRatio(),
            'rule_triggered_issue_count' => (float) QualityIssue::where('source', QualityIssue::SOURCE_RULE)->count(),
            'standard_count' => (float) QualityStandard::count(),
            'disabled_standard_count' => (float) QualityStandard::where('enabled', QualityStandard::DISABLED)->count(),
            default => 0.0,
        };
    }

    /**
     * 整改完成率 =（已处理+已关闭）/ 总数 × 100，与统计模块口径一致（四舍五入取整）。
     */
    private function resolvedRatio(): float
    {
        $total = (int) QualityIssue::count();

        if ($total === 0) {
            return 0.0;
        }

        $done = (float) QualityIssue::whereIn('status', [
            QualityIssue::STATUS_RESOLVED,
            QualityIssue::STATUS_CLOSED,
        ])->count();

        return round($done / $total * 100, 0, PHP_ROUND_HALF_UP);
    }

    /**
     * 供统计接口复用的「未关闭问题」查询条件。
     *
     * @return Builder<QualityIssue>
     */
    public function openIssueQuery(): Builder
    {
        return QualityIssue::whereIn('status', [QualityIssue::STATUS_PENDING, QualityIssue::STATUS_PROCESSING]);
    }
}
