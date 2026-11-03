<?php

namespace App\Services\DepartmentMonitor;

use App\Http\Requests\DepartmentMonitor\DepartmentMonitorSummaryRequest;
use App\Models\BedAdmission;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\WrnWarning;
use App\Enums\WarningStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * 科室监控总览（接口文档 02 §4.2.1）。
 *
 * 只返回顶部聚合：覆盖科室数、覆盖机构标签、在床数、未处理预警数、
 * 院内监控格子；分类统计/科室列表/ICU 预警/干预记录由独立接口承接。
 *
 * 口径：
 * - 科室/机构以本地 org_department（status='ENABLED'）落地，平台 API-02 同步结果；
 * - 在床数取 bed_admission 中 status='ACTIVE' 的记录数
 *   （部分唯一索引 uk_bed_admission_active_bed 保证每床至多一条 ACTIVE）；
 * - 未处理预警 = wrn_warning 未闭环（PENDING + PROCESSING）。
 */
class DepartmentMonitorSummaryService
{
    /**
     * @return array<string, mixed>
     */
    public function handle(DepartmentMonitorSummaryRequest $request): array
    {
        $orgId = $request->input('orgId');
        $deptId = $request->input('deptId');

        return [
            'deptCount' => $this->deptCount($orgId, $deptId),
            'orgTags' => $this->orgTags($orgId, $deptId),
            'inBedCount' => $this->inBedQuery($orgId, $deptId)->count(),
            'pendingWarningCount' => $this->pendingWarningCount($orgId, $deptId),
            'monitorCells' => $this->monitorCells($orgId, $deptId),
        ];
    }

    /**
     * 覆盖科室数：启用科室，按 orgId/deptId 收敛。
     */
    private function deptCount(?string $orgId, ?string $deptId): int
    {
        return $this->deptQuery($orgId, $deptId)->count();
    }

    /**
     * 覆盖机构标签：范围内启用科室去重 org_id 后回查机构主档。
     *
     * @return array<int, array<string, mixed>>
     */
    private function orgTags(?string $orgId, ?string $deptId): array
    {
        $orgIds = $this->deptQuery($orgId, $deptId)->distinct()->pluck('org_id');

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
    private function monitorCells(?string $orgId, ?string $deptId): array
    {
        $counts = $this->inBedQuery($orgId, $deptId)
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
     * 未闭环预警数。
     */
    private function pendingWarningCount(?string $orgId, ?string $deptId): int
    {
        return WrnWarning::query()
            ->whereIn('status', [WarningStatus::PENDING->value, WarningStatus::PROCESSING->value])
            ->when($orgId !== null, fn (Builder $q) => $q->where('org_id', $orgId))
            ->when($deptId !== null, fn (Builder $q) => $q->where('dept_id', $deptId))
            ->count();
    }

    private function inBedQuery(?string $orgId, ?string $deptId): Builder
    {
        return BedAdmission::query()
            ->where('status', BedAdmission::STATUS_ACTIVE)
            ->when($orgId !== null, fn (Builder $q) => $q->where('org_id', $orgId))
            ->when($deptId !== null, fn (Builder $q) => $q->where('dept_id', $deptId));
    }

    private function deptQuery(?string $orgId, ?string $deptId): Builder
    {
        return OrgDepartment::query()
            ->where('status', 'ENABLED')
            ->when($orgId !== null, fn (Builder $q) => $q->where('org_id', $orgId))
            ->when($deptId !== null, fn (Builder $q) => $q->where('id', $deptId));
    }
}
