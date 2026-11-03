<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\ConsultationStatus;
use App\Enums\Consultation\SlaStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\SysDutyQueue;
use App\Models\SysDutyShift;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 会诊接单/分派（接口文档 4.3.5）。
 *
 * 抢单语义：条件更新 `WHERE id AND assignment_status='PENDING'`，
 * 受影响行数为 0 即已被他人承接，返回 409 并带回 data.currentAssignee。
 *
 * 承接状态（assignment_status）与会诊状态（status）分别写：
 *   assignment_status=ACCEPTED 表示有人接了；
 *   status=ACCEPTED 表示已接诊未开始；接单不等于开始会诊。
 *
 * 分派（传 doctorId）要求操作人是目标队列管理员，且被分派医生在队列当班名单内。
 */
class ConsultationAcceptService
{
    public function __construct(
        private readonly DutyQueueResolver $queueResolver,
        private readonly ConsultationNameLookup $names,
        private readonly AssignmentPresenter $assignmentPresenter,
        private readonly ConsultationTimelineWriter $timeline,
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

            $this->assertAcceptable($locked, $version);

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

        return [
            'data' => $this->payload($consultation),
            'msg' => $result['msg'],
        ];
    }

    /**
     * 可接单性校验：状态、承接状态、乐观锁。
     */
    private function assertAcceptable(CstConsultation $consultation, int $version): void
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
     * 解析承接人：分派取指定医生，接单取当前登录用户。
     */
    private function resolveAssignee(CstConsultation $consultation, ?int $doctorId, User $operator): User
    {
        if ($doctorId === null) {
            return $operator;
        }

        $queue = $this->queue($consultation);

        if ($queue === null) {
            throw new BusinessException(
                '该会诊未配置值班队列，无法分派',
                ResponseCode::FORBIDDEN,
                null,
                403
            );
        }

        if (! $this->isQueueAdmin($queue, $operator)) {
            throw new BusinessException(
                '只有队列管理员可以分派会诊',
                ResponseCode::FORBIDDEN,
                null,
                403
            );
        }

        $doctor = User::query()
            ->select(['id', 'name', 'org_id', 'dept_id'])
            ->find($doctorId);

        if ($doctor === null) {
            throw new BusinessException('指定医生不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if (! $this->isOnDuty($queue, $doctor)) {
            throw new BusinessException(
                '被分派医生不在该队列当班名单内',
                ResponseCode::FORBIDDEN,
                null,
                403
            );
        }

        return $doctor;
    }

    /**
     * 队列管理员：sys_duty_queue.admin_user_ids 含操作人。
     */
    private function isQueueAdmin(SysDutyQueue $queue, User $operator): bool
    {
        $adminIds = $queue->admin_user_ids ?? [];

        return in_array((int) $operator->id, array_map('intval', $adminIds), true);
    }

    /**
     * 当班判定：该医生出现在队列当前时刻的班次名单里。
     */
    private function isOnDuty(SysDutyQueue $queue, User $doctor): bool
    {
        $shifts = SysDutyShift::query()
            ->where('queue_id', $queue->id)
            ->onDutyAt(Carbon::now())
            ->get();

        foreach ($shifts as $shift) {
            $userIds = array_map('intval', $shift->user_ids ?? []);

            if (in_array((int) $doctor->id, $userIds, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 抢单写入。
     *
     * 条件更新保证并发下只有一人成功；本人重复接单返回幂等结果。
     *
     * @return array{consultation: CstConsultation, msg: string}
     */
    private function applyAccept(CstConsultation $consultation, User $assignee, User $operator): array
    {
        $assigneeId = (int) $assignee->id;

        if ($consultation->assignment_status === AssignmentStatus::ACCEPTED->value) {
            if ((int) $consultation->assignee_id === $assigneeId) {
                // 本人重复接单：幂等返回当前结果
                return ['consultation' => $consultation, 'msg' => '您已承接该申请'];
            }

            throw new BusinessException(
                '该申请已由 '.$this->assigneeName($consultation).' 承接',
                ResponseCode::BUSINESS_RULE_EXCEEDED,
                $this->conflictData($consultation),
                409
            );
        }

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

    private function queue(CstConsultation $consultation): ?SysDutyQueue
    {
        if ($consultation->queue_id === null) {
            return null;
        }

        return SysDutyQueue::query()->find($consultation->queue_id);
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
