<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;
use App\Models\SysDutyQueue;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 发起会诊转交（接口文档 4.3.21）。
 *
 * 只把 assignment_status 置为 TRANSFERRING 并生成一条 PENDING 转交记录，
 * **负责人不立即变更**：对方接受后才切换 assignee_id；
 * 拒绝或超时未处理则原负责人继续跟进。会诊 status 不受影响。
 *
 * 超时未处理的旧记录在发起前就地收敛（ConsultationHandoverExpireService），
 * 否则 TRANSFERRING 状态与 PENDING 唯一索引会让这张单永远无法再次转交。
 */
class ConsultationHandoverCreateService
{
    /**
     * 待确认时限：固定 30 分钟。
     */
    private const EXPIRE_MINUTES = 30;

    public function __construct(
        private readonly HandoverTargetResolver $targetResolver,
        private readonly HandoverPresenter $presenter,
        private readonly ConsultationNameLookup $names,
        private readonly ConsultationTimelineWriter $timeline,
        private readonly ConsultationHandoverExpireService $expireService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function create(
        int $consultationId,
        ?int $targetDoctorId,
        ?int $targetQueueId,
        string $reason,
        int $version,
        User $operator
    ): array {
        $result = DB::transaction(function () use (
            $consultationId,
            $targetDoctorId,
            $targetQueueId,
            $reason,
            $version,
            $operator
        ): array {
            $consultation = CstConsultation::query()->lockForUpdate()->find($consultationId);

            if ($consultation === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            // 先把已超时的待确认转交就地收敛（置 EXPIRED + 承接状态回退 ACCEPTED），
            // 否则会诊会一直卡在 TRANSFERRING：既过不了下面的可转交校验，
            // 也过不了唯一索引 uk_cst_handover_pending（status='PENDING' 唯一）。
            $this->expireService->expireForConsultation($consultation);

            $this->assertTransferable($consultation, $version);
            $this->assertOperator($consultation, $operator);

            $target = $this->targetResolver->resolve($consultation, $targetDoctorId, $targetQueueId);

            if ($target['doctorId'] !== null) {
                $this->targetResolver->assertDoctorEligible($consultation, $target['doctorId']);
            }

            $this->assertNoPendingHandover($consultationId);

            $record = CstConsultationHandover::query()->create([
                'consultation_id' => $consultation->id,
                'from_doctor_id' => (int) $consultation->assignee_id,
                'to_doctor_id' => $target['doctorId'],
                'to_queue_id' => $target['queueId'],
                'reason' => $reason,
                'status' => 'PENDING',
                'created_by' => (int) $operator->id,
                'created_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMinutes(self::EXPIRE_MINUTES),
            ]);

            // 负责人不变，只把承接状态置为转交待确认
            $consultation->assignment_status = AssignmentStatus::TRANSFERRING->value;
            $consultation->version = (int) $consultation->version + 1;
            $consultation->updated_by = (int) $operator->id;
            $consultation->save();

            $this->timeline->record(
                $consultation,
                'HANDOVER',
                $consultation->status,
                $consultation->status,
                '发起会诊转交：'.$reason,
                $operator
            );

            return ['handover' => $record, 'version' => (int) $consultation->version];
        });

        $handover = $result['handover'];

        Log::channel('business')->info('会诊转交已发起', [
            'consultation_id' => $handover->consultation_id,
            'handover_id' => $handover->id,
            'to_doctor_id' => $handover->to_doctor_id,
            'to_queue_id' => $handover->to_queue_id,
        ]);

        return [
            'consultationId' => (string) $handover->consultation_id,
            'handover' => $this->presentHandover($handover),
            'assignmentStatus' => AssignmentStatus::TRANSFERRING->value,
            'version' => $result['version'],
        ];
    }

    /**
     * 可转交性：承接状态必须是 ACCEPTED，版本号一致。
     */
    private function assertTransferable(CstConsultation $consultation, int $version): void
    {
        if ($consultation->assignment_status === AssignmentStatus::TRANSFERRING->value) {
            throw new BusinessException(
                '转交待确认期间不允许再次转交',
                ResponseCode::HANDOVER_PENDING,
                null,
                409
            );
        }

        if ($consultation->assignment_status !== AssignmentStatus::ACCEPTED->value) {
            throw new BusinessException(
                '仅已接单的会诊可发起转交',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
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
     * 发起人：当前负责人或队列管理员。
     */
    private function assertOperator(CstConsultation $consultation, User $operator): void
    {
        if ($consultation->assignee_id !== null && (int) $consultation->assignee_id === (int) $operator->id) {
            return;
        }

        if ($this->isQueueAdmin($consultation, $operator)) {
            return;
        }

        throw new BusinessException(
            '只有当前负责人或值班队列管理员可以发起转交',
            ResponseCode::FORBIDDEN,
            null,
            403
        );
    }

    private function isQueueAdmin(CstConsultation $consultation, User $operator): bool
    {
        if ($consultation->queue_id === null) {
            return false;
        }

        $queue = SysDutyQueue::query()->find($consultation->queue_id);

        if ($queue === null) {
            return false;
        }

        $adminIds = array_map('intval', $queue->admin_user_ids ?? []);

        return in_array((int) $operator->id, $adminIds, true);
    }

    /**
     * 同一会诊同时只允许一条 PENDING 转交记录。
     */
    private function assertNoPendingHandover(int $consultationId): void
    {
        $exists = CstConsultationHandover::query()
            ->where('consultation_id', $consultationId)
            ->where('status', 'PENDING')
            ->exists();

        if ($exists) {
            throw new BusinessException(
                '该会诊已有待确认的转交记录',
                ResponseCode::DUPLICATE_SUBMISSION,
                null,
                409
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function presentHandover(CstConsultationHandover $handover): array
    {
        $users = $this->names->users([
            $handover->from_doctor_id,
            $handover->to_doctor_id,
            $handover->created_by,
        ]);
        $queueNames = $this->names->queues([$handover->to_queue_id]);

        return $this->presenter->present($handover, $users, $queueNames);
    }
}
