<?php

namespace App\Services\DepartmentMonitor;

use App\Enums\WarningStatus;
use App\Http\Requests\DepartmentMonitor\DepartmentMonitorSummaryRequest;
use App\Models\BedAdmission;
use App\Models\OrgOrganization;
use App\Models\WrnWarning;
use Illuminate\Database\Eloquent\Builder;

/**
 * 科室监控总览（接口文档 02 §4.2.1）。
 *
 * 只返回顶部聚合：覆盖科室数、覆盖机构标签、在床数、未处理预警数、
 * 院内监控格子；分类统计/科室列表/ICU 预警/干预记录由独立接口承接。
 *
 * 口径（统一由 DepartmentMonitorScope 收敛）：
 * - 科室/机构以本地 org_department（status='ENABLED'、未软删、机构未软删）落地，
 *   平台 API-02 同步结果；
 * - 在床数取 bed_admission 中 status='ACTIVE' 的记录数
 *   （部分唯一索引 uk_bed_admission_active_bed 保证每床至多一条 ACTIVE），且必须落在有效科室；
 * - 未处理预警 = wrn_warning 未闭环（PENDING + PROCESSING），且必须落在有效科室；
 * - 科室维度与在床/预警维度使用同一作用域，避免“覆盖科室 0 但在床数 > 0”。
 */
class DepartmentMonitorSummaryService
{
    public function __construct(
        private readonly DepartmentMonitorScopeResolver $scopeResolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(DepartmentMonitorSummaryRequest $request): array
    {
        $scope = $this->scopeResolver->resolve(
            $request->input('orgId'),
            $request->input('deptId'),
        );

        return [
            'deptCount' => $scope->departmentQuery()->count(),
            'orgTags' => $this->orgTags($scope),
            'inBedCount' => $scope->apply($this->inBedQuery())->count(),
            'pendingWarningCount' => $scope->apply($this->pendingWarningQuery())->count(),
            'monitorCells' => $this->monitorCells($scope),
        ];
    }

    /**
     * 覆盖机构标签：有效科室去重 org_id 后回查机构主档。
     *
     * @return array<int, array<string, mixed>>
     */
    private function orgTags(DepartmentMonitorScope $scope): array
    {
        $orgIds = $scope->departmentQuery()->distinct()->pluck('org_id');

        return OrgOrganization::query()
            ->whereIn('id', $orgIds)
            ->orderBy('id')
            ->get(['id', 'name', 'short_name'])
            ->map(fn (OrgOrganization $org): array => [
                'orgId' => (string) $org->id,
                'orgName' => $org->name,
                'shortName' => $org->short_name,
            ])
            ->all();
    }

    /**
     * 院内监控格子：固定三格（危重/关注/平稳），按在床 severity 分组计数。
     *
     * @return array<int, array<string, mixed>>
     */
    private function monitorCells(DepartmentMonitorScope $scope): array
    {
        $counts = $scope->apply($this->inBedQuery())
            ->selectRaw('severity, COUNT(*) AS total')
            ->groupBy('severity')
            ->pluck('total', 'severity');

        return [
            ['key' => 'critical', 'name' => '危重', 'value' => (int) ($counts[BedAdmission::SEVERITY_CRITICAL] ?? 0), 'tone' => 'danger'],
            ['key' => 'attention', 'name' => '关注', 'value' => (int) ($counts[BedAdmission::SEVERITY_ATTENTION] ?? 0), 'tone' => 'warning'],
            ['key' => 'stable', 'name' => '平稳', 'value' => (int) ($counts[BedAdmission::SEVERITY_STABLE] ?? 0), 'tone' => 'success'],
        ];
    }

    /**
     * 未闭环预警查询，机构/科室由作用域统一收敛。
     */
    private function pendingWarningQuery(): Builder
    {
        return WrnWarning::query()
            ->whereIn('status', [WarningStatus::PENDING->value, WarningStatus::PROCESSING->value]);
    }

    /**
     * 在床查询，机构/科室由作用域统一收敛。
     */
    private function inBedQuery(): Builder
    {
        return BedAdmission::query()->where('status', BedAdmission::STATUS_ACTIVE);
    }
}
