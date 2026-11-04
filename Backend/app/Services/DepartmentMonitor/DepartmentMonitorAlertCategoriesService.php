<?php

namespace App\Services\DepartmentMonitor;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorAlertCategoriesRequest;
use App\Models\WrnWarning;
use App\Services\Warning\WarningPeriod;
use App\Services\Warning\WarningPeriodResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 分类预警统计（接口文档 02 §4.2.2）。
 *
 * 按预警分类聚合统计周期内的预警：总数/已处置/待处置 + 待处置色调 + 最近待处理记录。
 *
 * 口径（已与 §3.2 依赖分析对齐）：
 * - 展示分类固定三项：LAB_CRITICAL / VASOACTIVE / VITAL_NEWS，OTHER 兜底类不展示；
 * - total（分类总数）= 展示分类数（3），list 恒返回 3 项、空分类补 0；
 * - handled = status='HANDLED'；pending = status IN ('PENDING','PROCESSING')；
 *   IGNORED 计入 total、不计入 handled/pending（口径见依赖分析 §6 待确认 #13）；
 * - pendingTone：该分类待处置中存在 CRITICAL 严重度 → danger，否则 warning，无待处置 → null；
 * - note：该分类最近一条待处理记录（triggered_at DESC），text 取
 *   description ?? trigger_metric+trigger_value ?? warning_name。
 */
class DepartmentMonitorAlertCategoriesService
{
    /**
     * @var array<int, WarningCategory> 展示分类（固定顺序）。
     */
    private const DISPLAY_CATEGORIES = [
        WarningCategory::LAB_CRITICAL,
        WarningCategory::VASOACTIVE,
        WarningCategory::VITAL_NEWS,
    ];

    /**
     * @var array<int, string> 待处置 = 未闭环状态。
     */
    private const PENDING_STATUSES = [
        WarningStatus::PENDING,
        WarningStatus::PROCESSING,
    ];

    public function __construct(private readonly WarningPeriodResolver $periodResolver) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(DepartmentMonitorAlertCategoriesRequest $request): array
    {
        $period = $this->periodResolver->resolve(
            $request->input('period'),
            $request->input('startDate'),
            $request->input('endDate'),
        );
        $orgId = $request->input('orgId');
        $deptId = $request->input('deptId');

        $window = $this->window($orgId, $deptId, $period);
        $counts = $this->countsByCategory($window);

        return [
            'list' => $this->buildList($window, $counts),
            'total' => count(self::DISPLAY_CATEGORIES),
            'updatedAt' => $this->updatedAt($orgId, $deptId),
        ];
    }

    /**
     * 统计窗口：机构/科室 + 触发时间区间。
     */
    private function window(?string $orgId, ?string $deptId, WarningPeriod $period): Builder
    {
        return WrnWarning::query()
            ->when($orgId !== null, fn (Builder $q) => $q->where('org_id', $orgId))
            ->when($deptId !== null, fn (Builder $q) => $q->where('dept_id', $deptId))
            ->whereBetween('triggered_at', [$period->start, $period->end]);
    }

    /**
     * 按分类聚合计数，键为分类字符串值。
     *
     * @return Collection<string, array{total: int, handled: int, pending: int, criticalPending: int}>
     */
    private function countsByCategory(Builder $window): Collection
    {
        $pending = array_map(fn (WarningStatus $s): string => $s->value, self::PENDING_STATUSES);

        return (clone $window)
            ->selectRaw(
                'category, '
                .'COUNT(*) AS total, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS handled, '
                .'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) AS pending, '
                .'SUM(CASE WHEN status IN (?, ?) AND severity = ? THEN 1 ELSE 0 END) AS critical_pending',
                [
                    WarningStatus::HANDLED->value,
                    $pending[0], $pending[1],
                    $pending[0], $pending[1], WarningSeverity::CRITICAL->value,
                ]
            )
            ->groupBy('category')
            ->get()
            ->keyBy(fn (WrnWarning $row): string => $this->categoryKey($row));
    }

    /**
     * @param  Collection<string, array{total: int, handled: int, pending: int, criticalPending: int}>  $counts
     * @return array<int, array<string, mixed>>
     */
    private function buildList(Builder $window, Collection $counts): array
    {
        return array_map(
            fn (WarningCategory $category): array => $this->buildItem($window, $counts, $category),
            self::DISPLAY_CATEGORIES,
        );
    }

    /**
     * @param  Collection<string, array{total: int, handled: int, pending: int, criticalPending: int}>  $counts
     * @return array<string, mixed>
     */
    private function buildItem(Builder $window, Collection $counts, WarningCategory $category): array
    {
        $row = $counts->get($category->value) ?? ['total' => 0, 'handled' => 0, 'pending' => 0, 'criticalPending' => 0];

        $pending = (int) $row['pending'];

        return [
            'key' => $category->value,
            'name' => $category->label(),
            'total' => (int) $row['total'],
            'handled' => (int) $row['handled'],
            'pending' => $pending,
            'pendingTone' => $this->pendingTone($pending, (int) $row['criticalPending']),
            'note' => $pending > 0 ? $this->latestPendingNote($window, $category) : null,
        ];
    }

    /**
     * 待处置色调：存在 CRITICAL 待处置 → danger，否则 warning，无待处置 → null。
     */
    private function pendingTone(int $pending, int $criticalPending): ?string
    {
        if ($pending === 0) {
            return null;
        }

        return $criticalPending > 0 ? 'danger' : 'warning';
    }

    /**
     * 该分类最近一条待处理记录（triggered_at DESC）。
     *
     * @return array<string, mixed>|null
     */
    private function latestPendingNote(Builder $window, WarningCategory $category): ?array
    {
        $pending = array_map(fn (WarningStatus $s): string => $s->value, self::PENDING_STATUSES);

        $warning = (clone $window)
            ->where('category', $category->value)
            ->whereIn('status', $pending)
            ->with('patient:id,name')
            ->orderByDesc('triggered_at')
            ->orderByDesc('id')
            ->first();

        if ($warning === null) {
            return null;
        }

        return [
            'patientId' => $warning->patient_id !== null ? (string) $warning->patient_id : null,
            'patientName' => $warning->patient?->name,
            'text' => $this->noteText($warning),
            'status' => $warning->status?->value,
        ];
    }

    /**
     * 预警文本：description 优先，其次指标+数值，最后预警名。
     */
    private function noteText(WrnWarning $warning): ?string
    {
        if ($warning->description !== null && $warning->description !== '') {
            return $warning->description;
        }

        $metric = trim((string) $warning->trigger_metric);
        $value = trim((string) $warning->trigger_value);

        if ($metric !== '' && $value !== '') {
            return $metric.' '.$value;
        }

        return $warning->warning_name ?: null;
    }

    /**
     * 数据更新时间：取范围内最后一次变更，无数据取当前时间（同预警总览口径）。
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
     * 行分类键：兼容枚举 cast 与原值两种形态。
     */
    private function categoryKey(WrnWarning $row): string
    {
        $category = $row->category;

        return $category instanceof WarningCategory ? $category->value : (string) $row->getAttribute('category');
    }
}