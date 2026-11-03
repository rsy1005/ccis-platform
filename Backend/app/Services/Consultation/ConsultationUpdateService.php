<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\ConsultationSource;
use App\Enums\Consultation\ConsultationStatus;
use App\Enums\Consultation\MediaMode;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\SysDutyQueue;
use App\Models\User;
use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 修改会诊单（接口文档 4.3.4）。
 *
 * 可改范围：仅 status=WAITING（尚未接诊）的会诊单；
 * 字段白名单：目标机构 / 目标科室 / 指定医生 / 标题 / 备注。
 *
 * 变更目标医生需重建外部房间：先结束旧房间，再按同一 consultNo 重新建房，
 * 房间字段仍由会诊室直写，主系统只读。
 *
 * 目标变更后重新解析值班队列与应接单时限——否则队列与目标不一致，
 * 接单路由会落到错误的科室/机构（口径与 4.3.2 建单一致）。
 */
class ConsultationUpdateService
{
    public function __construct(
        private readonly DutyQueueResolver $queueResolver,
        private readonly RoomClientInterface $roomClient,
        private readonly ConsultationTimelineWriter $timeline,
    ) {}

    /**
     * @param  array<string, mixed>  $input  已过校验的入参（snake_case）
     * @return array<string, mixed>
     */
    public function update(int $id, array $input, User $operator): array
    {
        $consultation = CstConsultation::query()
            ->with(['applicant:id,name'])
            ->find($id);

        if ($consultation === null) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $this->assertUpdatable($consultation, (int) $input['version']);

        $changes = $this->resolveChanges($consultation, $input);
        $doctorChanged = $changes['doctorChanged'];

        $this->applyChanges($consultation, $changes, $operator);

        $consultation->refresh();

        if ($doctorChanged) {
            $this->rebuildRoom($consultation);
            $consultation->refresh();
        }

        Log::channel('business')->info('会诊单已修改', [
            'consultation_id' => $consultation->id,
            'consult_no' => $consultation->consult_no,
            'doctor_changed' => $doctorChanged,
        ]);

        return $this->payload($consultation);
    }

    /**
     * 校验可改性与乐观锁。
     */
    private function assertUpdatable(CstConsultation $consultation, int $version): void
    {
        if ($consultation->status !== ConsultationStatus::WAITING->value) {
            throw new BusinessException(
                '仅待接诊的会诊单可修改',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($consultation->assignment_status === AssignmentStatus::TRANSFERRING->value) {
            throw new BusinessException(
                '转交待确认期间不允许修改会诊单',
                ResponseCode::HANDOVER_PENDING,
                null,
                409
            );
        }

        if ($version !== (int) $consultation->version) {
            throw new BusinessException(
                '数据已被他人修改，请刷新后重试',
                ResponseCode::DATA_VERSION_CONFLICT,
                null,
                409
            );
        }
    }

    /**
     * 解析本次要落的目标字段。
     *
     * @param  array<string, mixed>  $input
     * @return array{orgId: ?int, deptId: ?int, doctorId: ?int, doctor: ?User, queue: ?SysDutyQueue, slaDeadline: ?Carbon, title: ?string, remark: ?string, doctorChanged: bool, targetChanged: bool}
     */
    private function resolveChanges(CstConsultation $consultation, array $input): array
    {
        $orgId = $this->id($input['target_org_id'] ?? null) ?? $this->id($consultation->target_org_id);
        $deptId = $this->id($input['target_dept_id'] ?? null);
        $doctor = $this->doctor($input['target_doctor_id'] ?? null);

        $orgChanged = $orgId !== null && $orgId !== $this->id($consultation->target_org_id);
        $deptChanged = $deptId !== null && $deptId !== $this->id($consultation->target_dept_id);
        $doctorChanged = $doctor !== null && (int) $doctor->id !== $this->id($consultation->target_doctor_id);

        // 科室未显式指定时跟随医生所属科室（与 4.3.2 建单一致）
        if ($deptId === null && $doctor !== null) {
            $deptId = $this->id($doctor->dept_id);
        }

        $targetChanged = $orgChanged || $deptChanged || $doctorChanged;

        $queue = null;
        $slaDeadline = null;

        if ($targetChanged) {
            $queue = $this->resolveQueue($orgId, $deptId, $doctor, $consultation);

            // 未指定医生又解析不到队列 → 无人能接单，按建单口径拒绝
            if ($doctor === null && $queue === null) {
                throw new BusinessException(
                    '该科室未配置值班队列',
                    ResponseCode::DUTY_QUEUE_NOT_CONFIGURED,
                    null,
                    422
                );
            }

            $slaDeadline = $queue === null
                ? null
                : Carbon::now()->addMinutes((int) $queue->confirm_limit_minutes);
        }

        return [
            'orgId' => $orgId,
            'deptId' => $deptId,
            'doctorId' => $doctor === null ? null : (int) $doctor->id,
            'doctor' => $doctor,
            'queue' => $queue,
            'slaDeadline' => $slaDeadline,
            'title' => $input['title'] ?? null,
            'remark' => $input['remark'] ?? null,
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
     * 落库变更。
     *
     * @param  array<string, mixed>  $changes
     */
    private function applyChanges(CstConsultation $consultation, array $changes, User $operator): void
    {
        if ($changes['targetChanged']) {
            $consultation->target_org_id = $changes['orgId'];
            $consultation->target_dept_id = $changes['deptId'];
            $consultation->target_doctor_id = $changes['doctorId'];
            $consultation->queue_id = $changes['queue']?->id;
            $consultation->sla_deadline = $changes['slaDeadline'];
        }

        if ($changes['title'] !== null) {
            $consultation->title = $changes['title'];
        }

        if ($changes['remark'] !== null) {
            $consultation->remark = $changes['remark'];
        }

        $consultation->version = (int) $consultation->version + 1;
        $consultation->updated_by = (int) $operator->id;
        $consultation->save();

        $this->timeline->record(
            $consultation,
            'NOTE',
            $consultation->status,
            $consultation->status,
            '修改会诊单',
            $operator
        );
    }

    /**
     * 重建外部房间：结束旧房间 → 按同一 consultNo 重新建房。
     *
     * 失败不回滚业务修改，只置 PLACEHOLDER + rtc_sync_status=2 待重试。
     */
    private function rebuildRoom(CstConsultation $consultation): void
    {
        $sessionId = $consultation->rtc_session_id;

        if ($sessionId !== null && $sessionId !== '') {
            $closed = $this->roomClient->deleteRoom($sessionId);

            if (($closed['ok'] ?? false) !== true) {
                Log::channel('business')->warning('会诊修改时结束旧房间失败，仍继续建房', [
                    'consultation_id' => $consultation->id,
                    'session_id' => $sessionId,
                    'reason' => $closed['error'] ?? null,
                ]);
            }
        }

        $applicant = $consultation->applicant;
        $room = $this->roomClient->createRoom(
            (string) $consultation->consult_no,
            (string) ($applicant?->id ?? $consultation->applicant_id),
            (string) ($applicant?->name ?? ''),
            (string) $consultation->title
        );

        if (($room['ok'] ?? false) !== true) {
            $consultation->forceFill([
                'media_mode' => MediaMode::PLACEHOLDER->value,
                'rtc_sync_status' => 2,
            ])->save();

            Log::channel('business')->warning('会诊修改后音视频未就绪', [
                'consultation_id' => $consultation->id,
                'consult_no' => $consultation->consult_no,
                'reason' => $room['error'] ?? null,
            ]);
        }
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

    /**
     * @return array<string, mixed>
     */
    private function payload(CstConsultation $consultation): array
    {
        return [
            'id' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'title' => $consultation->title,
            'status' => $consultation->status,
            'targetOrgId' => $this->idString($consultation->target_org_id),
            'targetDeptId' => $this->idString($consultation->target_dept_id),
            'targetDoctorId' => $this->idString($consultation->target_doctor_id),
            'remark' => $consultation->remark,
            'version' => (int) $consultation->version,
            'updatedAt' => optional($consultation->updated_at)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * ID 一律按字符串返回（bigint 超过 JS 安全整数会丢精度）。
     */
    private function idString(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }

    private function id(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
