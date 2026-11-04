<?php

namespace App\Services\DepartmentMonitor;

use App\Enums\Org\DepartmentStatus;
use App\Models\OrgDepartment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * 科室监控数据范围（接口文档 02 §4.2）。
 *
 * 全模块统一口径：只统计“当前有效科室”——status='ENABLED'、未软删、
 * 且所属机构未软删。显式传 deptId 时该科室已在解析阶段校验，直接按 ID 收敛；
 * 否则所有业务表都必须限定到有效科室集合，避免出现“覆盖科室 0 但在床数 > 0”。
 *
 * orgId 由解析器归一：只传 deptId 时取该科室当前所属机构，防止跨机构历史脏数据串号。
 */
class DepartmentMonitorScope
{
    public function __construct(
        public readonly ?string $orgId,
        public readonly ?string $deptId,
    ) {}

    /**
     * 有效科室主档查询（覆盖科室数、机构标签、科室列表共用）。
     */
    public function departmentQuery(): Builder
    {
        return OrgDepartment::query()
            ->where('status', DepartmentStatus::ENABLED->value)
            ->whereIn('org_id', fn (QueryBuilder $query) => $query
                ->from('org_organization')
                ->select('id')
                ->whereNull('deleted_at'))
            ->when($this->orgId !== null, fn (Builder $query) => $query->where('org_id', $this->orgId))
            ->when($this->deptId !== null, fn (Builder $query) => $query->where('id', $this->deptId));
    }

    /**
     * 收敛业务表（在床/预警/ICU 筛查）。
     *
     * 显式 deptId：直接按科室过滤；同时按归一后的 orgId 过滤，防止跨机构历史脏数据串号。
     * 未传 deptId：按 orgId + 有效科室子查询收敛；未传 orgId 时只限定到有效科室集合。
     */
    public function apply(Builder $query, string $orgColumn = 'org_id', string $deptColumn = 'dept_id'): Builder
    {
        if ($this->deptId !== null) {
            return $query
                ->where($deptColumn, $this->deptId)
                ->when($this->orgId !== null, fn (Builder $q) => $q->where($orgColumn, $this->orgId));
        }

        return $query
            ->when($this->orgId !== null, fn (Builder $q) => $q->where($orgColumn, $this->orgId))
            ->whereIn($deptColumn, fn (QueryBuilder $sub) => $sub
                ->from('org_department')
                ->select('id')
                ->where('status', DepartmentStatus::ENABLED->value)
                ->whereNull('deleted_at')
                ->whereIn('org_id', fn (QueryBuilder $orgQuery) => $orgQuery
                    ->from('org_organization')
                    ->select('id')
                    ->whereNull('deleted_at')));
    }
}
