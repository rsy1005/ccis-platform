<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;
use App\Models\CstParticipant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 接受会诊转交（接口文档 4.3.22）。
 *
 * 转交记录置 ACCEPTED，会诊 assignee_id 切换为接收人、assignment_status 回 ACCEPTED，
 * 接收人加入参与人（role=2 接诊），原负责人退出负责人角色改为参与方（role=3）但保留在参与人中。
 * 会诊 status 不受影响。
 *
 * 记录已过待确认时限时：就地收敛为 EXPIRED（承接状态回退 ACCEPTED、留痕），
 * 事务提交后返回 409 —— 不能在事务内抛异常，否则收敛会被一起回滚。
 */
class ConsultationHandoverAcceptService
{
    private const ROLE_ASSIGNEE = 2;

    private const ROLE_PARTICIPANT = 3;

    public function __construct(
        private readonly HandoverTargetResolver $targetResolver,
        private readonly AssignmentPresenter $assignmentPresenter,
        private readonly DutyQueueResolver $queueResolver,
        private readonly ConsultationTimelineWriter $timeline,
        private readonly ConsultationHandoverExpireService $expireService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function accept(int $consultationId, int $handoverId, int $version, User $operator): array
    {
        $result = DB::transaction(function () use ($consultationId, $handoverId, $version, $operator): array {
            $consultation = CstConsultation::query()->lockForUpdate()->find($consultationId);

            if ($consultation === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            $handover = $this->pendingHandover($consultation, $handoverId);

            if ($this->isExpired($handover)) {
                // 就地收敛：置 EXPIRED + 承接状态回退 ACCEPTED + 留痕。
                // 收敛要在事务提交后才生效，所以这里只标记，事务外再抛 409。
                $this->expireService->expireForConsultation($consultation);

                return ['expired' => true];
            }

            if ($version !== (int) $consultation->version) {
                throw new BusinessException(
                    '数据已被他人修改，请刷新后重试',
                    ResponseCode::DATA_VERSION_CONFLICT,
                    null,
                    409
                );
            }

            $this->targetResolver->assertCanHandle($consultation, $handover, $operator);

            $assignee = $this->resolveAssignee($consultation, $handover, $operator);

            $now = Carbon::now();
            $handover->status = 'ACCEPTED';
            $handover->handled_by = (int) $operator->id;
            $handover->handled_at = $now;
            $handover->save();

            $consultation->assignment_status = AssignmentStatus::ACCEPTED->value;
            $consultation->assignee_id = (int) $assignee->id;
            // 转交接受后重置接单时间；原接单时间留在转交记录里留痕
            $consultation->assigned_at = $now;
            $consultation->version = (int) $consultation->version + 1;
            $consultation->updated_by = (int) $operator->id;
            $consultation->save();

            $this->switchParticipants($consultation, $handover, $assignee, $operator);

            $this->timeline->record(
                $consultation,
                'HANDOVER',
                $consultation->status,
                $consultation->status,
                '接受会诊转交',
                $operator
            );

            return [
                'expired' => false,
                'consultation' => $consultation,
                'handover' => $handover,
                'acceptedAt' => $now,
            ];
        });

        if ($result['expired'] === true) {
            throw new BusinessException(
                '该转交记录已超时',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        $consultation = $result['consultation'];
        $consultation->load(['dutyQueue', 'assignee:id,name']);

        Log::channel('business')->info('会诊转交已接受', [
            'consultation_id' => $consultation->id,
            'handover_id' => $result['handover']->id,
            'assignee_id' => $consultation->assignee_id,
        ]);

        return [
            'consultationId' => (string) $consultation->id,
            'assignment' => $this->assignment($consultation),
            'handover' => [
                'id' => (string) $result['handover']->id,
                'status' => 'ACCEPTED',
                'acceptedAt' => $result['acceptedAt']->format('Y-m-d H:i:s'),
            ],
            'version' => (int) $consultation->version,
        ];
    }

    /**
     * 只能处理 PENDING 记录；已处理 409。
     */
    private function pendingHandover(CstConsultation $consultation, int $handoverId): CstConsultationHandover
    {
        $handover = CstConsultationHandover::query()
            ->where('consultation_id', $consultation->id)
            ->where('id', $handoverId)
            ->first();

        if ($handover === null) {
            throw new BusinessException('转交记录不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if ($handover->status === 'EXPIRED') {
            throw new BusinessException(
                '该转交记录已超时',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($handover->status !== 'PENDING') {
            throw new BusinessException(
                '该转交记录已处理，不能重复操作',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        return $handover;
    }

    /**
     * 是否已过待确认时限。
     */
    private function isExpired(CstConsultationHandover $handover): bool
    {
        return $handover->expires_at !== null && $handover->expires_at->isPast();
    }

    /**
     * 新的负责人：指定医生转交取该医生；转给队列时取当前操作人（当班人员）。
     */
    private function resolveAssignee(
        CstConsultation $consultation,
        CstConsultationHandover $handover,
        User $operator
    ): User {
        if ($handover->to_doctor_id !== null) {
            return $this->targetResolver->assertDoctorEligible($consultation, (int) $handover->to_doctor_id);
        }

        return $operator;
    }

    /**
     * 参与人角色切换：接收人置为接诊（role=2），原负责人降为参与方（role=3）。
     */
    private function switchParticipants(
        CstConsultation $consultation,
        CstConsultationHandover $handover,
        User $assignee,
        User $operator
    ): void {
        $fromDoctorId = $handover->from_doctor_id;

        if ($fromDoctorId !== null) {
            CstParticipant::query()
                ->where('consultation_id', $consultation->id)
                ->where('user_id', $fromDoctorId)
                ->where('role', self::ROLE_ASSIGNEE)
                ->update([
                    'role' => self::ROLE_PARTICIPANT,
                    'role_name' => '参与方',
                ]);
        }

        // 同一人可能已以参与方（role=3）在参与人表中，按文档「新增/更新为 role=2」
        // 优先复用已有行，避免同一人在参与人列表出现两条记录。
        $existing = CstParticipant::query()
            ->where('consultation_id', $consultation->id)
            ->where('user_id', $assignee->id)
            ->orderByRaw('CASE WHEN role = ? THEN 0 ELSE 1 END', [self::ROLE_ASSIGNEE])
            ->orderBy('id')
            ->first();

        if ($existing !== null) {
            $existing->role = self::ROLE_ASSIGNEE;
            $existing->role_name = '接诊';
            $existing->name = $assignee->name;
            $existing->save();

            return;
        }

        CstParticipant::query()->create([
            'consultation_id' => $consultation->id,
            'user_id' => (int) $assignee->id,
            'role' => self::ROLE_ASSIGNEE,
            'role_name' => '接诊',
            'name' => $assignee->name,
            'source' => 'LOCAL',
            'online' => false,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function assignment(CstConsultation $consultation): array
    {
        $queue = $consultation->dutyQueue;
        $fallbackDoctor = $queue === null
            ? null
            : ($this->queueResolver->fallbackDoctorsForQueues([$queue])[(int) $queue->id] ?? null);

        return $this->assignmentPresenter->present($consultation, $queue, $fallbackDoctor);
    }
}
