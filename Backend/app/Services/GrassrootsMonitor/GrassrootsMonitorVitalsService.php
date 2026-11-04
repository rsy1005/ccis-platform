<?php

namespace App\Services\GrassrootsMonitor;

use App\Http\Requests\GrassrootsMonitor\GrassrootsMonitorVitalsRequest;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * 体征一览查询服务（接口文档 02 §4.6.2）。
 *
 * 口径：
 * - 行 = ACTIVE 在院记录（bed_admission），床位/患者/机构名称 join 主数据；
 * - 体征取 bed_admission 的 latest_* 快照列（与床位详情 4.3.5 同源）；
 * - id = 该住院记录最近一条 clin_vital 记录 ID（无体征为 null）；
 * - cameraOnline = 该床位绑定 CAMERA 设备（与床位列表口径一致）；
 * - 排序 severity（CRITICAL>ATTENTION>STABLE）desc → news desc → updatedAt desc；
 * - 不返回视频流地址，单路查看走 4.6.3。
 */
class GrassrootsMonitorVitalsService
{
    /**
     * @return array<string, mixed>
     */
    public function list(GrassrootsMonitorVitalsRequest $request): array
    {
        $pagination = $request->paginationData();

        $paginator = $this->query($request)
            ->orderByRaw("case ba.severity when 'CRITICAL' then 3 when 'ATTENTION' then 2 else 1 end desc")
            ->orderByDesc('ba.latest_news_score')
            ->orderByDesc('ba.updated_at')
            ->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = collect($paginator->items())->map(fn (object $row): array => $this->item($row))->all();

        return $result;
    }

    /**
     * 查询构建（join 主数据 + 过滤条件）。
     */
    private function query(GrassrootsMonitorVitalsRequest $request): Builder
    {
        $query = DB::table('bed_admission as ba')
            ->leftJoin('bed_bed as bb', fn ($join) => $join->on('bb.id', '=', 'ba.bed_id')->whereNull('bb.deleted_at'))
            ->leftJoin('org_organization as oo', fn ($join) => $join->on('oo.id', '=', 'ba.org_id')->whereNull('oo.deleted_at'))
            ->leftJoin('pat_patient as pp', fn ($join) => $join->on('pp.id', '=', 'ba.patient_id')->whereNull('pp.deleted_at'))
            ->where('ba.status', 'ACTIVE');

        $this->filters($request, $query);

        return $query->selectRaw(implode("\n            ", [
            'ba.id,',
            '(select cv.id from clin_vital cv where cv.admission_id = ba.id order by cv.measured_at desc, cv.id desc limit 1) as vital_id,',
            'ba.org_id, oo.name as institution_name, ba.source_system,',
            'ba.patient_id, pp.name as patient_name, pp.gender, pp.age, ba.diagnosis,',
            'ba.bed_no, bb.bed_status,',
            "exists (select 1 from dev_device dv where dv.bed_id = ba.bed_id and dv.device_type = 'CAMERA' and dv.deleted_at is null) as camera_online,",
            'ba.latest_hr, ba.latest_spo2, ba.latest_rr, ba.latest_temp, ba.latest_nibp, ba.latest_news_score,',
            'ba.severity, ba.updated_at',
        ]));
    }

    /**
     * 过滤条件：机构（institutionId/orgId 同列）、科室、严重程度、关键字、更新时间。
     */
    private function filters(GrassrootsMonitorVitalsRequest $request, Builder $query): void
    {
        $orgId = $request->input('institutionId') ?? $request->input('orgId');
        $query->when($orgId !== null, fn (Builder $q) => $q->where('ba.org_id', $orgId));
        $query->when($request->input('deptId') !== null, fn (Builder $q) => $q->where('ba.dept_id', $request->input('deptId')));
        $query->when($request->input('severity') !== null, fn (Builder $q) => $q->where('ba.severity', $request->input('severity')));
        $query->when($request->input('updatedSince') !== null, fn (Builder $q) => $q->where('ba.updated_at', '>=', $request->input('updatedSince')));

        $pattern = LikePattern::contains($request->input('keyword'));
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern): void {
                // 关键字按接口说明匹配：患者名称 / 住院流水号 / 诊断 / 床号
                $q->where('pp.name', 'like', $pattern)
                    ->orWhere('ba.admission_no', 'like', $pattern)
                    ->orWhere('ba.diagnosis', 'like', $pattern)
                    ->orWhere('ba.bed_no', 'like', $pattern);
            });
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function item(object $row): array
    {
        return [
            'id' => $row->vital_id !== null ? (string) $row->vital_id : null,
            'admissionId' => (string) $row->id,
            'institutionId' => $row->org_id !== null ? (string) $row->org_id : null,
            'institutionName' => $row->institution_name,
            'source' => $row->source_system,
            'patientId' => $row->patient_id !== null ? (string) $row->patient_id : null,
            'patientName' => $row->patient_name,
            'gender' => $row->gender,
            'age' => $row->age !== null ? (int) $row->age : null,
            'diagnosis' => $row->diagnosis,
            'bedNo' => $row->bed_no,
            'bedStatus' => $row->bed_status,
            'cameraOnline' => (bool) $row->camera_online,
            'hr' => $row->latest_hr !== null ? (int) $row->latest_hr : null,
            'spo2' => $row->latest_spo2 !== null ? (int) $row->latest_spo2 : null,
            'rr' => $row->latest_rr !== null ? (int) $row->latest_rr : null,
            'temp' => $row->latest_temp !== null ? (float) $row->latest_temp : null,
            'nibp' => $row->latest_nibp,
            'news' => $row->latest_news_score !== null ? (int) $row->latest_news_score : null,
            'severity' => $row->severity,
            'updatedAt' => $row->updated_at !== null ? date('Y-m-d H:i:s', strtotime($row->updated_at)) : null,
        ];
    }
}
