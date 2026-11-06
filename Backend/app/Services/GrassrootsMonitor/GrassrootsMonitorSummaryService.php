<?php

namespace App\Services\GrassrootsMonitor;

use App\Models\BedAdmission;
use App\Models\CstConsultation;
use App\Models\OrgOrganization;
use App\Support\Cache\CacheKey;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * 基层监护汇总查询服务（接口文档 02 §4.6.1）。
 *
 * 口径：
 * - 监护机构 = 存在 ACTIVE 在院记录的机构（orgId/deptId 收敛）；
 * - 机构在线 = 该机构存在采集状态 COLLECTING 的设备（与床位详情 online 口径一致）；
 * - critical/attention/stable 按 bed_admission.severity 统计在院记录数；
 * - feedCount = cst_consultation.biz_category=MONITOR 的会诊单数（决议 Q17）；
 * - 缓存 8 秒（文档 5—10 秒区间），统计数字与机构列表同源。
 */
class GrassrootsMonitorSummaryService
{
    /** 缓存秒数（文档：5—10 秒） */
    private const CACHE_SECONDS = 8;

    /** 远程监护会诊单分类（cst_consultation.biz_category） */
    private const BIZ_CATEGORY_MONITOR = 'MONITOR';

    /**
     * @return array<string, mixed>
     */
    public function summary(?string $orgId, ?string $deptId): array
    {
        if (app()->environment('testing')) {
            return $this->compute($orgId, $deptId);
        }

        $key = CacheKey::make('grassroots', 'summary', (string) $orgId, (string) $deptId);

        /** @var array<string, mixed> $result */
        $result = Cache::remember($key, self::CACHE_SECONDS, fn (): array => $this->compute($orgId, $deptId));

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function compute(?string $orgId, ?string $deptId): array
    {
        $admissions = $this->activeAdmissions($orgId, $deptId);

        $severityCounts = (clone $admissions)
            ->selectRaw('severity, COUNT(*) AS cnt')
            ->groupBy('severity')
            ->pluck('cnt', 'severity');

        $institutions = $this->institutions($orgId, $deptId);
        $onlineOrgIds = $this->onlineOrgIds($institutions->pluck('id')->all());

        return [
            'institutionCount' => $institutions->count(),
            'onlineCount' => $institutions->whereIn('id', $onlineOrgIds)->count(),
            'feedCount' => CstConsultation::query()
                ->where('biz_category', self::BIZ_CATEGORY_MONITOR)
                ->count(),
            'criticalCount' => (int) ($severityCounts['CRITICAL'] ?? 0),
            'attentionCount' => (int) ($severityCounts['ATTENTION'] ?? 0),
            'stableCount' => (int) ($severityCounts['STABLE'] ?? 0),
            'updatedAt' => Carbon::now()->format('Y-m-d H:i:s'),
            'institutions' => $institutions
                ->map(fn (OrgOrganization $org): array => [
                    'id' => (string) $org->id,
                    'name' => $org->name,
                    'type' => $org->type,
                    'online' => $onlineOrgIds->contains($org->id),
                    'patientCount' => (int) ($this->patientCounts($orgId, $deptId)[$org->id] ?? 0),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * 在院记录查询（ACTIVE），机构/科室收敛。
     */
    private function activeAdmissions(?string $orgId, ?string $deptId): \Illuminate\Database\Eloquent\Builder
    {
        return BedAdmission::query()
            ->where('status', BedAdmission::STATUS_ACTIVE)
            ->when($orgId !== null, fn ($q) => $q->where('org_id', $orgId))
            ->when($deptId !== null, fn ($q) => $q->where('dept_id', $deptId));
    }

    /**
     * 监护机构列表：存在在院记录的机构，按 ID 升序。
     *
     * @return \Illuminate\Support\Collection<int, OrgOrganization>
     */
    private function institutions(?string $orgId, ?string $deptId): \Illuminate\Support\Collection
    {
        $orgIds = $this->activeAdmissions($orgId, $deptId)
            ->select('org_id')
            ->distinct()
            ->pluck('org_id');

        return OrgOrganization::query()
            ->whereIn('id', $orgIds)
            ->orderBy('id')
            ->get(['id', 'name', 'type']);
    }

    /**
     * 在管患者数（按机构分组，键为 org_id）。
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function patientCounts(?string $orgId, ?string $deptId): \Illuminate\Support\Collection
    {
        return $this->activeAdmissions($orgId, $deptId)
            ->selectRaw('org_id, COUNT(*) AS cnt')
            ->groupBy('org_id')
            ->pluck('cnt', 'org_id');
    }

    /**
     * 在线机构 ID：存在 COLLECTING 设备（含摄像头与监护设备）的机构。
     *
     * @param  array<int, int|string>  $orgIds
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function onlineOrgIds(array $orgIds): \Illuminate\Support\Collection
    {
        if ($orgIds === []) {
            return collect();
        }

        return DB::table('dev_device')
            ->whereIn('org_id', $orgIds)
            ->where('collection_status', 'COLLECTING')
            ->whereNull('deleted_at')
            ->distinct()
            ->pluck('org_id');
    }
}
