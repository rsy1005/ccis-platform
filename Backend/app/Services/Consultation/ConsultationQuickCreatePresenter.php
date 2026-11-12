<?php

namespace App\Services\Consultation;

use App\Models\EmsAmbulance;
use App\Models\PatPatient;

/**
 * 救护车一键发起会诊响应组装。
 *
 * 复用 ConsultationCreateService 的标准响应，只补救护车端展示需要的名称字段；
 * 专家/机构/科室名称按响应里的 ID 反查，复用旧单时展示的也是旧单真实目标，而不是本次选中的人。
 */
class ConsultationQuickCreatePresenter
{
    public function __construct(private readonly ConsultationNameLookup $names) {}

    /**
     * @param  array<string, mixed>  $data  4.3.2 标准响应
     * @return array<string, mixed>
     */
    public function present(array $data, EmsAmbulance $vehicle): array
    {
        $orgNames = $this->names->organizations([$data['targetOrgId'] ?? null]);
        $deptNames = $this->names->departments([$data['targetDeptId'] ?? null]);
        $doctors = $this->names->users([$data['targetDoctorId'] ?? null]);

        $orgId = $this->id($data['targetOrgId'] ?? null);
        $deptId = $this->id($data['targetDeptId'] ?? null);
        $doctorId = $this->id($data['targetDoctorId'] ?? null);

        return $data + [
            'vehicleId' => (string) $vehicle->id,
            'vehicleCode' => $vehicle->vehicle_code,
            'patientName' => $this->patientName($data['patientId'] ?? null),
            'targetOrgName' => $orgId === null ? null : ($orgNames[$orgId] ?? null),
            'targetDeptName' => $deptId === null ? null : ($deptNames[$deptId] ?? null),
            'targetDoctorName' => $doctorId === null ? null : ($doctors[$doctorId]->name ?? null),
        ];
    }

    private function patientName(mixed $patientId): ?string
    {
        $id = $this->id($patientId);

        return $id === null ? null : PatPatient::query()->whereKey($id)->value('name');
    }

    private function id(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
