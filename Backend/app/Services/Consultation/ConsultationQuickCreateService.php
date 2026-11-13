<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\ConsultationSource;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsAmbulance;
use App\Models\User;

/**
 * 救护车一键发起远程会诊。
 *
 * 前端只上报车辆与专家，其余全部由服务端补全：
 *   - 事件 / 患者：按车辆当前进行中的调度任务反查，允许为空；
 *   - 目标机构 / 科室：取专家所属机构与科室，避免跨院专家落到急救中心；
 *   - 幂等：同车存在未结束会诊直接复用，不要求 event_id。
 *
 * 建单、建房与降级逻辑全部复用 ConsultationCreateService，本类不重复实现。
 */
class ConsultationQuickCreateService
{
    public function __construct(
        private readonly ConsultationVehicleContextResolver $contextResolver,
        private readonly ConsultationCreateService $createService,
        private readonly ConsultationQuickCreatePresenter $presenter,
    ) {}

    /**
     * @param  array<string, mixed>  $input  已过校验的入参（snake_case，仅 vehicle_id / target_doctor_id）
     * @return array{data: array<string, mixed>, msg: string}
     */
    public function create(array $input, User $applicant): array
    {
        $vehicle = EmsAmbulance::query()->find((int) $input['vehicle_id']);

        if ($vehicle === null) {
            throw new BusinessException('车辆不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $doctor = $this->doctor((int) $input['target_doctor_id']);
        $context = $this->contextResolver->resolve((int) $vehicle->id);

        $result = $this->createService->create([
            'source' => ConsultationSource::AMBULANCE->value,
            'vehicle_id' => (int) $vehicle->id,
            'event_id' => $context['eventId'],
            'patient_id' => $context['patientId'],
            'target_org_id' => (int) $doctor->org_id,
            'target_dept_id' => $doctor->dept_id === null ? null : (int) $doctor->dept_id,
            'target_doctor_id' => (int) $doctor->id,
        ], $applicant, true);

        return [
            'data' => $this->presenter->present($result['data'], $vehicle),
            'msg' => $result['msg'],
        ];
    }

    private function doctor(int $doctorId): User
    {
        $doctor = User::query()
            ->select(['id', 'name', 'org_id', 'dept_id'])
            ->whereKey($doctorId)
            ->where('occupation', 'DOCTOR')
            ->where('status', 'ENABLED')
            ->first();

        if ($doctor === null) {
            throw new BusinessException('会诊专家不存在或不可用', ResponseCode::PARAM_ERROR, null, 422);
        }

        if ($doctor->org_id === null) {
            throw new BusinessException('会诊专家未归属机构，无法发起会诊', ResponseCode::PARAM_ERROR, null, 422);
        }

        return $doctor;
    }
}
