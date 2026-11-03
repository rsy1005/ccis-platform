<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Http\Requests\EmergencyDispatch\Patient\PatientListRequest;
use App\Models\ClinRecord;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\PatRegistration;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use App\Support\Security\Masker;

/**
 * 患者列表查询（GET /api/v1/patients，接口文档 01 §4.4.1）。
 *
 * 分页查询患者主档，返回患者摘要与当前登记单摘要；
 * 支持身份维度筛选（差异清单 04）；不返回病历、体征、NEWS 明细。
 */
class PatientListQueryService
{
    public function list(PatientListRequest $request): array
    {
        $page = $request->paginationData();
        $keyword = $request->keyword();

        $query = PatPatient::query()
            ->when($keyword !== null, function ($q) use ($keyword) {
                $pattern = LikePattern::contains($keyword);

                $q->where(function ($w) use ($pattern) {
                    $w->where('name', 'like', $pattern)
                        ->orWhere('patient_no', 'like', $pattern)
                        ->orWhere('temp_no', 'like', $pattern)
                        ->orWhereIn('id', ClinRecord::query()
                            ->select('patient_id')
                            ->where('chief_complaint', 'like', $pattern));
                });
            })
            ->when($request->input('identityStatus') !== null, fn ($q) => $q->where('identity_status', $request->input('identityStatus')))
            ->when($request->input('patientType') !== null, fn ($q) => $q->where('patient_type', $request->input('patientType')))
            ->when($request->input('stage') !== null, fn ($q) => $q->where('stage', $request->input('stage')))
            ->when($request->input('source') !== null, fn ($q) => $q->where('source', $request->input('source')))
            ->when($request->input('focus') !== null, fn ($q) => $q->where('focus', (bool) $request->input('focus')))
            ->when($request->input('orgId') !== null, fn ($q) => $q->where('org_id', $request->input('orgId')))
            ->when($request->input('deptId') !== null, fn ($q) => $q->where('dept_id', $request->input('deptId')))
            ->when($request->input('registrationStatus') !== null, function ($q) use ($request) {
                $q->whereIn('id', PatRegistration::query()
                    ->select('patient_id')
                    ->where('status', $request->input('registrationStatus')));
            })
            ->orderBy('id', 'desc');

        $paginator = $query->paginate($page['pageSize'], ['*'], 'pageNum', $page['pageNum']);
        $patients = $paginator->getCollection();

        // 当前登记单：每患者取最新一条
        $registrationMap = PatRegistration::query()
            ->whereIn('patient_id', $patients->pluck('id'))
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('patient_id');

        $orgNameMap = OrgOrganization::query()
            ->whereIn('id', $patients->pluck('org_id')->filter())
            ->pluck('name', 'id');

        $list = $patients->map(function (PatPatient $patient) use ($registrationMap, $orgNameMap) {
            return $this->presentItem($patient, $registrationMap, $orgNameMap);
        });

        $paginator->setCollection($list);

        return PageResult::from($paginator);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, PatRegistration>>  $registrationMap
     * @param  \Illuminate\Support\Collection<int, string>  $orgNameMap
     * @return array<string, mixed>
     */
    private function presentItem(
        PatPatient $patient,
        \Illuminate\Support\Collection $registrationMap,
        \Illuminate\Support\Collection $orgNameMap
    ): array {
        /** @var PatRegistration|null $registration */
        $registration = $registrationMap->get($patient->id)?->first();

        return [
            'id' => (string) $patient->id,
            'patientNo' => $patient->patient_no,
            'tempNo' => $patient->temp_no,
            'patientType' => $patient->patient_type,
            'identityStatus' => $patient->identity_status,
            'linkedPatientId' => $patient->linked_patient_id === null ? null : (string) $patient->linked_patient_id,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'age' => $patient->age,
            'ageUnit' => $patient->age_unit,
            'phone' => Masker::phone($patient->phone),
            'stage' => $patient->stage,
            'source' => $patient->source,
            'focus' => (bool) $patient->focus,
            'orgId' => $patient->org_id === null ? null : (string) $patient->org_id,
            'orgName' => $orgNameMap->get($patient->org_id),
            'currentRegistration' => $registration === null ? null : [
                'id' => (string) $registration->id,
                'registrationNo' => $registration->registration_no,
                'status' => $registration->status,
                'checkStatus' => $registration->check_status,
                'submittedAt' => $registration->submitted_at?->format('Y-m-d H:i:s'),
            ],
        ];
    }
}
