<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\ConsultationSource;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\PatPatient;
use App\Models\SysDutyQueue;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 会诊发起时的目标解析（目标机构 / 科室 / 指定医生 / 值班队列 / 应接单时限）。
 *
 * 解析顺序（接口文档 4.3.2）：
 *   机构：入参 > 当前登录用户所属机构（都没有则报参数缺失，不猜一个机构出来）
 *   科室：入参 > 指定医生所属科室（都不给则保持为空，详情按空值展示）
 *   队列：指定医生时优先取该医生所属队列，再退回目标机构+科室+来源
 *   队列四步回退由 DutyQueueResolver 负责，这里只决定「按什么坐标去问」
 *
 * 未指定医生时：解析不到队列 → 422 DUTY_QUEUE_NOT_CONFIGURED；
 * 队列存在但当前无人可接（无兜底医生且无当班人员）→ 同样 422。
 * 按基线要求不得静默落成无人接单。
 */
class ConsultationTargetResolver
{
    public function __construct(private readonly DutyQueueResolver $queueResolver) {}

    /**
     * @param  array<string, mixed>  $input  已过校验的入参（snake_case）
     * @return array{orgId: int, deptId: ?int, doctorId: ?int, doctor: ?User, patient: ?PatPatient, queue: ?SysDutyQueue, slaDeadline: ?Carbon}
     */
    public function resolve(array $input, User $applicant, ConsultationSource $source): array
    {
        $orgId = $this->id($input['target_org_id'] ?? null)
            ?? $this->id($applicant->org_id);

        if ($orgId === null) {
            throw new BusinessException(
                '目标机构不能为空，且当前账号未归属机构',
                ResponseCode::PARAM_MISSING,
                null,
                422
            );
        }

        $deptId = $this->id($input['target_dept_id'] ?? null);
        $doctor = $this->doctor($input['target_doctor_id'] ?? null);
        $queue = $this->resolveQueue($orgId, $deptId, $source, $doctor);

        if ($deptId === null && $doctor !== null) {
            $deptId = $this->id($doctor->dept_id);
        }

        // 仍未确定科室时，取解析到的值班队列所属科室（机构级队列可能带科室）
        if ($deptId === null && $queue !== null && $queue->dept_id !== null) {
            $deptId = (int) $queue->dept_id;
        }

        if ($doctor === null) {
            if ($queue === null) {
                throw new BusinessException(
                    '该科室未配置值班队列',
                    ResponseCode::DUTY_QUEUE_NOT_CONFIGURED,
                    null,
                    422
                );
            }

            // 队列存在但当前无人可接（无兜底医生且无当班人员）同样算不可用，
            // 否则会落成一张永远没人接的单（接口文档 4.3.26）。
            $this->queueResolver->assertUsable($queue);
        }

        return [
            'orgId' => $orgId,
            'deptId' => $deptId,
            'doctorId' => $doctor === null ? null : (int) $doctor->id,
            'doctor' => $doctor,
            'patient' => $this->patient($input['patient_id'] ?? null),
            'queue' => $queue,
            'slaDeadline' => $queue === null ? null : Carbon::now()->addMinutes((int) $queue->confirm_limit_minutes),
        ];
    }

    private function resolveQueue(
        int $orgId,
        ?int $deptId,
        ConsultationSource $source,
        ?User $doctor
    ): ?SysDutyQueue {
        if ($doctor !== null) {
            $doctorOrgId = $this->id($doctor->org_id);

            if ($doctorOrgId !== null) {
                $queue = $this->queueResolver->resolve($doctorOrgId, $this->id($doctor->dept_id), $source);

                if ($queue !== null) {
                    return $queue;
                }
            }
        }

        return $this->queueResolver->resolve($orgId, $deptId, $source);
    }

    private function doctor(mixed $value): ?User
    {
        $doctorId = $this->id($value);

        if ($doctorId === null) {
            return null;
        }

        $doctor = User::query()
            ->select(['id', 'name', 'org_id', 'dept_id'])
            ->find($doctorId);

        if ($doctor === null) {
            throw new BusinessException('指定医生不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $doctor;
    }

    private function patient(mixed $value): ?PatPatient
    {
        $patientId = $this->id($value);

        if ($patientId === null) {
            return null;
        }

        $patient = PatPatient::query()
            ->select(['id', 'name', 'patient_no'])
            ->find($patientId);

        if ($patient === null) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $patient;
    }

    private function id(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
