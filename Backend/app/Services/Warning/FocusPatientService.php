<?php

namespace App\Services\Warning;

use App\Http\Requests\Warning\FocusPatientRequest;
use App\Models\BedAdmission;
use App\Models\EmsEvent;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * 重点关注患者（接口文档 02 §4.1.5）。
 *
 * 基础集合 = 有预警记录的患者；onlyFocus 再叠加患者关注标记。
 * 每行取最近一条预警（受 status/severity/机构/科室筛选约束）与最近一次急救事件主诉。
 */
class FocusPatientService
{
    /**
     * @return array{pageNum: int, pageSize: int, total: int, list: array}
     */
    public function handle(FocusPatientRequest $request): array
    {
        $query = PatPatient::query()
            ->select(['id', 'patient_no', 'name', 'gender', 'age', 'org_id', 'dept_id', 'source', 'focus']);

        $this->applyFilters($query, $request);

        $query
            ->selectSub($this->latestTriggeredSubquery(), 'last_triggered_at')
            ->orderByDesc('last_triggered_at')
            ->orderBy('id');

        $pagination = $request->paginationData();
        $paginator = $query->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = $this->mapRows(collect($paginator->items()), $request);

        return $result;
    }

    /**
     * 患者必须存在匹配筛选条件的预警；onlyFocus 叠加 focus 标记。
     */
    private function applyFilters(Builder $query, FocusPatientRequest $request): void
    {
        $orgId = $request->input('orgId');
        $deptId = $request->input('deptId');
        $severity = $request->input('severity');
        $status = $request->input('status');

        $query->whereExists(function ($sub) use ($orgId, $deptId, $severity, $status): void {
            $sub->selectRaw('1')
                ->from('wrn_warning')
                ->whereColumn('wrn_warning.patient_id', 'pat_patient.id')
                ->whereNull('wrn_warning.deleted_at')
                ->when($orgId !== null, fn ($q) => $q->where('wrn_warning.org_id', $orgId))
                ->when($deptId !== null, fn ($q) => $q->where('wrn_warning.dept_id', $deptId))
                ->when($severity !== null, fn ($q) => $q->where('wrn_warning.severity', $severity))
                ->when($status !== null, fn ($q) => $q->where('wrn_warning.status', $status));
        });

        if ($request->boolean('onlyFocus')) {
            $query->where('focus', true);
        }

        $pattern = LikePattern::contains($request->keyword());
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('name', 'like', $pattern)
                    ->orWhere('patient_no', 'like', $pattern)
                    ->orWhereExists(function ($sub) use ($pattern): void {
                        $sub->selectRaw('1')
                            ->from('ems_event')
                            ->whereColumn('ems_event.patient_id', 'pat_patient.id')
                            ->whereNull('ems_event.deleted_at')
                            ->where('chief_complaint', 'like', $pattern);
                    });
            });
        }
    }

    /**
     * 最近触发时间（用于排序）。
     */
    private function latestTriggeredSubquery(): Builder
    {
        return WrnWarning::query()
            ->select('triggered_at')
            ->whereColumn('patient_id', 'pat_patient.id')
            ->orderByDesc('triggered_at')
            ->limit(1);
    }

    /**
     * @param  Collection<int, PatPatient>  $patients
     * @return array<int, array<string, mixed>>
     */
    private function mapRows(Collection $patients, FocusPatientRequest $request): array
    {
        $ids = $patients->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        $warnings = $this->latestWarnings($ids, $request);
        $admissions = BedAdmission::query()
            ->whereIn('patient_id', $ids)
            ->where('status', 'ACTIVE')
            ->orderByDesc('admitted_at')
            ->get(['patient_id', 'org_id', 'dept_id', 'bed_no'])
            ->unique('patient_id')
            ->keyBy('patient_id');
        $events = EmsEvent::query()
            ->whereIn('patient_id', $ids)
            ->orderByDesc('occurred_at')
            ->get(['patient_id', 'chief_complaint'])
            ->unique('patient_id')
            ->keyBy('patient_id');

        [$orgNames, $deptNames] = $this->organizationNames($patients, $admissions);

        return $patients->map(function (PatPatient $patient) use ($warnings, $admissions, $events, $orgNames, $deptNames): array {
            $admission = $admissions->get($patient->id);
            $warning = $warnings->get($patient->id);
            $event = $events->get($patient->id);

            $orgId = $admission?->org_id ?? $patient->org_id;
            $deptId = $admission?->dept_id ?? $patient->dept_id;

            return [
                'patientId' => (string) $patient->id,
                'patientNo' => $patient->patient_no,
                'name' => $patient->name,
                'gender' => $patient->gender,
                'age' => $patient->age,
                'orgName' => $orgId !== null ? ($orgNames[$orgId] ?? null) : null,
                'deptName' => $deptId !== null ? ($deptNames[$deptId] ?? null) : null,
                'bedNo' => $admission?->bed_no,
                'complaint' => $event?->chief_complaint ?: '—',
                'source' => $patient->source,
                'warningName' => $warning?->warning_name,
                'severity' => $warning?->severity?->value,
                'status' => $warning?->status?->value,
                'lastTriggeredAt' => $warning?->triggered_at?->format('Y-m-d H:i:s'),
                'focus' => (bool) $patient->focus,
            ];
        })->all();
    }

    /**
     * 每名患者最近一条预警（按同一筛选条件）。
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, WrnWarning>
     */
    private function latestWarnings(array $ids, FocusPatientRequest $request): Collection
    {
        return WrnWarning::query()
            ->whereIn('patient_id', $ids)
            ->when($request->input('orgId') !== null, fn (Builder $q) => $q->where('org_id', $request->input('orgId')))
            ->when($request->input('deptId') !== null, fn (Builder $q) => $q->where('dept_id', $request->input('deptId')))
            ->when($request->input('severity') !== null, fn (Builder $q) => $q->where('severity', $request->input('severity')))
            ->when($request->input('status') !== null, fn (Builder $q) => $q->where('status', $request->input('status')))
            ->orderByDesc('triggered_at')
            ->orderByDesc('id')
            ->get(['patient_id', 'warning_name', 'severity', 'status', 'triggered_at'])
            ->unique('patient_id')
            ->keyBy('patient_id');
    }

    /**
     * 批量取机构/科室名称（优先按在院记录归属）。
     *
     * @param  Collection<int, PatPatient>  $patients
     * @param  Collection<int, BedAdmission>  $admissions
     * @return array{0: Collection<int|string, string>, 1: Collection<int|string, string>}
     */
    private function organizationNames(Collection $patients, Collection $admissions): array
    {
        $orgIds = $patients->pluck('org_id')
            ->merge($admissions->pluck('org_id'))
            ->filter()
            ->unique()
            ->all();
        $deptIds = $patients->pluck('dept_id')
            ->merge($admissions->pluck('dept_id'))
            ->filter()
            ->unique()
            ->all();

        return [
            OrgOrganization::query()->whereIn('id', $orgIds)->pluck('name', 'id'),
            OrgDepartment::query()->whereIn('id', $deptIds)->pluck('name', 'id'),
        ];
    }
}
