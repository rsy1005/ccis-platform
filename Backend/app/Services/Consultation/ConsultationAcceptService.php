<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\ConsultationStatus;
use App\Enums\Consultation\SlaStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\User;
use App\Services\Message\ConsultationInviteNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 会诊接单/分派（接口文档 4.3.5）。
 *
 * 抢单语义：先判「已被他人承接 / 本人重复接单」，再判 version，最后才条件更新
 * `WHERE id AND assignment_status='PENDING' AND version=?`。
 * 已被他人承接返回 409 并带回 data.currentAssignee；
 * 本人重复接单返回 200「您已承接该申请」，不重复写时间线。
 *
 * 承接状态（assignment_status）与会诊状态（status）分别写：
 *   assignment_status=ACCEPTED 表示有人接了；
 *   status=ACCEPTED 表示已接诊未开始；接单不等于开始会诊。
 *
 * 分派（传 doctorId）要求操作人是目标队列管理员，且被分派医生在队列当班名单内，
 * 校验集中在 ConsultationDispatchResolver。
 */
class ConsultationAcceptService
{
    public function __construct(
        private readonly DutyQueueResolver $queueResolver,
        private readonly ConsultationDispatchResolver $dispatchResolver,
        private readonly ConsultationNameLookup $names,
        private readonly AssignmentPresenter $assignmentPresenter,
        private readonly ConsultationTimelineWriter $timeline,
        private readonly ConsultationInviteNotifier $inviteNotifier,
    ) {}

    /**
     * @return array{data: array<string, mixed>, msg: string}
     */
    public function accept(int $id, ?int $doctorId, int $version, User $operator): array
    {
        $result = DB::transaction(function () use ($id, $doctorId, $version, $operator): array {
            $locked = CstConsultation::query()->lockForUpdate()->find($id);

            if ($locked === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            $this->assertAcceptable($locked);

            // 「已被他人承接」与「本人重复接单」的判定必须早于 version 校验：
            // 已被他人承接时要带回 currentAssignee，本人重复接单要幂等返回 200，
            // 这两种情况与 version 是否过期无关，先校验 version 会把结果盖成 30008。
            if ($locked->assignment_status === AssignmentStatus::ACCEPTED->value) {
                $candidateId = $doctorId ?? (int) $operator->id;

                if ((int) $locked->assignee_id === $candidateId) {
                    // 本人重复接单：幂等返回当前结果
                    return ['consultation' => $locked, 'msg' => '您已承接该申请'];
                }

                throw new BusinessException(
                    '该申请已由 '.$this->assigneeName($locked).' 承接',
                    ResponseCode::BUSINESS_RULE_EXCEEDED,
                    $this->conflictData($locked),
                    409
                );
            }

            $this->assertVersion($locked, $version);

            $assignee = $this->resolveAssignee($locked, $doctorId, $operator);

            return $this->applyAccept($locked, $assignee, $operator);
        });

        $consultation = $result['consultation'];
        $consultation->load(['dutyQueue', 'assignee:id,name']);

        Log::channel('business')->info('会诊已接单', [
            'consultation_id' => $consultation->id,
            'consult_no' => $consultation->consult_no,
            'assignee_id' => $consultation->assignee_id,
        ]);

        // 通知申请人「已有人接单」：放在事务外、日志之后，投递失败不影响接单结果。
        // 本人重复接单的幂等分支也会走到这里，重复投递由 MessageDispatcher 的幂等键拦住。
        $this->inviteNotifier->notifyAccepted(
            $consultation,
            $consultation->assignee ?? $operator
        );

        return [
            'data' => $this->payload($consultation),
            'msg' => $result['msg'],
        ];
    }

    /**
     * 可接单性校验：状态与承接状态。
     *
     * version 校验单独放在「承接冲突判定」之后，只针对我方尚未承接的分支。
     */
    private function assertAcceptable(CstConsultation $consultation): void
    {
        if (in_array($consultation->status, [
            ConsultationStatus::FINISHED->value,
            ConsultationStatus::CANCELLED->value,
        ], true)) {
            throw new BusinessException(
                '会诊已结束或已取消，不能接单',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($consultation->assignment_status === AssignmentStatus::TRANSFERRING->value) {
            throw new BusinessException(
                '转交待确认期间不允许接单，请先处理转交',
                ResponseCode::HANDOVER_PENDING,
                null,
                409
            );
        }
    }

    /**
     * 乐观锁：仅对「我方尚未承接」的分支生效。
     */
    private function assertVersion(CstConsultation $consultation, int $version): void
    {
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
     * 解析承接人：分派取指定医生（资格校验在分派解析器里），接单取当前登录用户。
     */
    private function resolveAssignee(CstConsultation $consultation, ?int $doctorId, User $operator): User
    {
        if ($doctorId === null) {
            return $operator;
        }

        return $this->dispatchResolver->resolve($consultation, $doctorId, $operator);
    }

    /**
     * 抢单写入。
     *
     * 条件更新保证并发下只有一人成功；「已被他人承接 / 本人重复接单」
     * 已在调用前判定完毕，这里只处理真正要落库的那一次。
     *
     * @return array{consultation: CstConsultation, msg: string}
     */
    private function applyAccept(CstConsultation $consultation, User $assignee, User $operator): array
    {
        $assigneeId = (int) $assignee->id;

        $affected = CstConsultation::query()
            ->where('id', $consultation->id)
            ->where('assignment_status', AssignmentStatus::PENDING->value)
            ->where('version', (int) $consultation->version)
            ->update([
                'assignment_status' => AssignmentStatus::ACCEPTED->value,
                'assignee_id' => $assigneeId,
                'assigned_at' => Carbon::now(),
                'accepted_doctor_id' => $assigneeId,
                'accepted_dept_id' => $assignee->dept_id,
                'accepted_at' => Carbon::now(),
                'status' => ConsultationStatus::ACCEPTED->value,
                // 接单后时限状态固定 NORMAL，assigned_at 保留用于首响时长统计
                'sla_status' => SlaStatus::NORMAL->value,
                'version' => (int) $consultation->version + 1,
                'updated_by' => (int) $operator->id,
                'updated_at' => Carbon::now(),
            ]);

        if ($affected === 0) {
            // 兜底：持锁事务内该条件更新必然命中 1 行，命中 0 说明条件被外部改写，
            // 仍按「已被他人承接」返回，避免静默返回未接单的单子。
            throw new BusinessException(
                '该申请已由 '.$this->assigneeName($consultation->refresh()).' 承接',
                ResponseCode::BUSINESS_RULE_EXCEEDED,
                $this->conflictData($consultation->refresh()),
                409
            );
        }

        $consultation->refresh();

        $this->timeline->record(
            $consultation,
            'ACCEPT',
            ConsultationStatus::WAITING->value,
            ConsultationStatus::ACCEPTED->value,
            '会诊接单',
            $operator
        );

        return ['consultation' => $consultation, 'msg' => '接单成功'];
    }

    /**
     * 抢单失败时带回当前负责人。
     *
     * @return array<string, mixed>
     */
    private function conflictData(CstConsultation $consultation): array
    {
        return [
            'consultationId' => (string) $consultation->id,
            'currentAssignee' => [
                'assigneeId' => $consultation->assignee_id === null ? null : (string) $consultation->assignee_id,
                'assigneeName' => $this->assigneeName($consultation),
                'assignedAt' => optional($consultation->assigned_at)->format('Y-m-d H:i:s'),
            ],
            'version' => (int) $consultation->version,
        ];
    }

    private function assigneeName(CstConsultation $consultation): string
    {
        $users = $this->names->users([$consultation->assignee_id]);

        return $users[(int) $consultation->assignee_id]->name ?? '他人';
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CstConsultation $consultation): array
    {
        $queue = $consultation->dutyQueue;
        $fallbackDoctor = $queue === null
            ? null
            : ($this->queueResolver->fallbackDoctorsForQueues([$queue])[(int) $queue->id] ?? null);

        $users = $this->names->users([$consultation->accepted_doctor_id]);
        $deptNames = $this->names->departments([$consultation->accepted_dept_id]);

        return [
            'id' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'status' => $consultation->status,
            'assignment' => $this->assignmentPresenter->present($consultation, $queue, $fallbackDoctor),
            'acceptedDoctorId' => $consultation->accepted_doctor_id === null
                ? null
                : (string) $consultation->accepted_doctor_id,
            'acceptedDoctorName' => $users[(int) $consultation->accepted_doctor_id]->name ?? null,
            'acceptedDeptId' => $consultation->accepted_dept_id === null
                ? null
                : (string) $consultation->accepted_dept_id,
            'acceptedDeptName' => $deptNames[(int) $consultation->accepted_dept_id] ?? null,
            'acceptedAt' => optional($consultation->accepted_at)->format('Y-m-d H:i:s'),
            'version' => (int) $consultation->version,
            'updatedAt' => optional($consultation->updated_at)->format('Y-m-d H:i:s'),
        ];
    }
}
