<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\ConsultationSource;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\SysDutyQueue;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 修改会诊单时的目标解析（接口文档 4.3.4）。
 *
 * 字段语义：
 *   - 本次**显式传入**的键才参与变更；未传的键沿用原值；
 *   - 显式传 null 视为显式清空（目标科室 / 指定医生允许清空回队列接单）；
 *   - 科室未显式指定但指定了医生时，跟随医生所属科室（与 4.3.2 建单一致）。
 *
 * 目标（机构 / 科室 / 医生）变更后要重新解析值班队列与应接单时限，
 * 否则队列与目标不一致，接单路由会落到错误的科室/机构。
 */
class ConsultationUpdateTargetResolver
{
    public function __construct(private readonly DutyQueueResolver $queueResolver) {}

    /**
     * @param  array<string, mixed>  $input  已过校验的入参（snake_case，保留键存在性）
     * @return array{orgId: ?int, deptId: ?int, doctorId: ?int, queue: ?SysDutyQueue, slaDeadline: ?Carbon, doctorChanged: bool, targetChanged: bool}
     */
    public function resolve(CstConsultation $consultation, array $input): array
    {
        $doctorProvided = array_key_exists('target_doctor_id', $input);

        $orgId = array_key_exists('target_org_id', $input)
            ? $this->id($input['target_org_id'])
            : $this->id($consultation->target_org_id);

        $deptId = array_key_exists('target_dept_id', $input)
            ? $this->id($input['target_dept_id'])
            : $this->id($consultation->target_dept_id);

        $doctorId = $doctorProvided
            ? $this->id($input['target_doctor_id'])
            : $this->id($consultation->target_doctor_id);

        // 显式传了医生才校验存在性；未传时沿用原值，不反查历史医生
        $doctor = $doctorProvided
            ? ($doctorId === null ? null : $this->doctor($doctorId))
            : $this->findDoctor($doctorId);

        // 科室未显式指定但指定了医生时，跟随医生所属科室（与 4.3.2 建单一致）
        if (! array_key_exists('target_dept_id', $input) && $doctorProvided && $doctor !== null) {
            $deptId = $this->id($doctor->dept_id);
        }

        $orgChanged = $orgId !== $this->id($consultation->target_org_id);
        $deptChanged = $deptId !== $this->id($consultation->target_dept_id);
        $doctorChanged = $doctorProvided && $doctorId !== $this->id($consultation->target_doctor_id);
        $targetChanged = $orgChanged || $deptChanged || $doctorChanged;

        $queue = null;
        $slaDeadline = null;

        if ($targetChanged) {
            $queue = $this->resolveQueue($orgId, $deptId, $doctor, $consultation);

            if ($doctorId === null) {
                // 未指定医生：队列必须存在且当前可用，否则这张单永远没人接
                if ($queue === null) {
                    throw new BusinessException(
                        '该科室未配置值班队列',
                        ResponseCode::DUTY_QUEUE_NOT_CONFIGURED,
                        null,
                        422
                    );
                }

                $this->queueResolver->assertUsable($queue);
            }

            $slaDeadline = $queue === null
                ? null
                : Carbon::now()->addMinutes((int) $queue->confirm_limit_minutes);
        }

        return [
            'orgId' => $orgId,
            'deptId' => $deptId,
            'doctorId' => $doctorId,
            'queue' => $queue,
            'slaDeadline' => $slaDeadline,
            'doctorChanged' => $doctorChanged,
            'targetChanged' => $targetChanged,
        ];
    }

    /**
     * 目标变更后的队列解析：指定医生时优先该医生所属队列，再退回目标机构+科室+来源。
     */
    private function resolveQueue(
        ?int $orgId,
        ?int $deptId,
        ?User $doctor,
        CstConsultation $consultation
    ): ?SysDutyQueue {
        $source = ConsultationSource::from($consultation->source);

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

    /**
     * 显式指定的医生：不存在直接报 404。
     */
    private function doctor(int $doctorId): User
    {
        $doctor = User::query()
            ->select(['id', 'name', 'org_id', 'dept_id'])
            ->find($doctorId);

        if ($doctor === null) {
            throw new BusinessException('指定医生不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $doctor;
    }

    /**
     * 沿用原值时的医生：查不到就当没有（可能已被停用/删除），不阻断其他字段修改。
     */
    private function findDoctor(?int $doctorId): ?User
    {
        if ($doctorId === null) {
            return null;
        }

        return User::query()
            ->select(['id', 'name', 'org_id', 'dept_id'])
            ->find($doctorId);
    }

    private function id(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
