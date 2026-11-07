<?php

namespace App\Services\FiveCenters;

use App\Models\CtrPatient;
use App\Support\Context\RequestContext;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

/**
 * 中心在管患者列表（接口文档 02 §4.5.2）。
 *
 * 在管口径：中心下 status='ACTIVE' 且 left_at IS NULL 的患者；
 * 患者摘要（编号 / 姓名 / 性别 / 年龄）取自 pat_patient，
 * 主诉取 bed_admission.diagnosis（入院固化的诊断，文档关联表同源），
 * 值班医生取 sys_user；以上均 leftJoin，患者 / 床位 / 医生缺失不丢行。
 */
class FiveCentersPatientListService
{
    public function __construct(
        private readonly CenterResolver $resolver,
    ) {}

    /**
     * @param  array{code: string, bedNo?: string, keyword?: string, orgId?: string, stage?: string, pageNum: int, pageSize: int}  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, array<string, mixed>>}
     */
    public function list(array $filters): array
    {
        $center = $this->resolver->resolve($filters['code']);

        $page = $this->baseQuery($filters, (int) $center->id)
            ->paginate(perPage: $filters['pageSize'], page: $filters['pageNum'])
            ->through(fn ($row) => $this->formatRow($row));

        Log::channel('business')->info('五大中心患者列表查询', [
            'trace_id' => RequestContext::traceId(),
            'code' => $filters['code'],
            'total' => $page->total(),
        ]);

        return PageResult::from($page);
    }

    private function baseQuery(array $filters, int $centerId): Builder
    {
        $keyword = LikePattern::contains($filters['keyword'] ?? null);
        $bedNo = LikePattern::contains($filters['bedNo'] ?? null);

        return CtrPatient::query()
            ->where('ctr_patient.center_id', $centerId)
            ->where('ctr_patient.status', CtrPatient::STATUS_ACTIVE)
            ->whereNull('ctr_patient.left_at')
            ->leftJoin('pat_patient as pp', fn ($join) => $join->on('pp.id', '=', 'ctr_patient.patient_id')->whereNull('pp.deleted_at'))
            ->leftJoin('bed_admission as ba', fn ($join) => $join->on('ba.id', '=', 'ctr_patient.admission_id')->whereNull('ba.deleted_at'))
            ->leftJoin('sys_user as su', fn ($join) => $join->on('su.id', '=', 'ctr_patient.duty_doctor_id')->whereNull('su.deleted_at'))
            ->when($bedNo, fn ($query, $pattern) => $query->where('ctr_patient.bed_no', 'like', $pattern))
            ->when($filters['orgId'] ?? null, fn ($query, $value) => $query->where('pp.org_id', $value))
            ->when($filters['stage'] ?? null, fn ($query, $value) => $query->where('ctr_patient.stage', $value))
            ->when($keyword, fn ($query, $pattern) => $query->where(fn ($q) => $q
                ->where('pp.name', 'like', $pattern)
                ->orWhere('pp.patient_no', 'like', $pattern)
                ->orWhere('ba.diagnosis', 'like', $pattern)
                ->orWhere('ctr_patient.bed_no', 'like', $pattern)))
            ->selectRaw(
                'ctr_patient.id, ctr_patient.patient_id, ctr_patient.stage, ctr_patient.bed_no, '.
                'ctr_patient.duty_doctor_id, ctr_patient.joined_at, '.
                'pp.patient_no, pp.name as patient_name, pp.gender, pp.age, '.
                'ba.diagnosis, su.name as duty_doctor_name'
            )
            ->orderByDesc('ctr_patient.joined_at')
            ->orderByDesc('ctr_patient.id');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRow(CtrPatient $row): array
    {
        return [
            'patientId' => (string) $row->patient_id,
            'patientNo' => $row->patient_no,
            'name' => $row->patient_name,
            'gender' => $row->gender,
            'age' => $row->age !== null ? (int) $row->age : null,
            'chiefComplaint' => $row->diagnosis,
            'stage' => $row->stage,
            'bedNo' => $row->bed_no,
            'dutyDoctorId' => $row->duty_doctor_id !== null ? (string) $row->duty_doctor_id : null,
            'dutyDoctorName' => $row->duty_doctor_name,
            'joinedAt' => $row->joined_at?->format('Y-m-d H:i:s'),
        ];
    }
}