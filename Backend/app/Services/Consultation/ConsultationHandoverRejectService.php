<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 拒绝承接会诊转交（接口文档 4.3.23）。
 *
 * 转交记录置 REJECTED，assignment_status 回退为 ACCEPTED，
 * **原负责人继续跟进**（assignee_id 与 sla_deadline 都不变）。
 */
class ConsultationHandoverRejectService
{
    public function __construct(
        private readonly HandoverTargetResolver $targetResolver,
        private readonly ConsultationNameLookup $names,
        private readonly ConsultationTimelineWriter $timeline,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function reject(int $consultationId, int $handoverId, ?string $reason, int $version, User $operator): array
    {
        if ($reason === null) {
            throw new BusinessException(
                '拒绝原因不能为空',
                ResponseCode::PARAM_MISSING,
                null,
                422
            );
        }

        $result = DB::transaction(function () use ($consultationId, $handoverId, $reason, $version, $operator): array {
            $consultation = CstConsultation::query()->lockForUpdate()->find($consultationId);

            if ($consultation === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            $handover = $this->pendingHandover($consultation, $handoverId);

            if ($version !== (int) $consultation->version) {
                throw new BusinessException(
                    '数据已被他人修改，请刷新后重试',
                    ResponseCode::DATA_VERSION_CONFLICT,
                    null,
                    409
                );
            }

            $this->targetResolver->assertCanHandle($consultation, $handover, $operator);

            $now = Carbon::now();
            $handover->status = 'REJECTED';
            $handover->reject_reason = $reason;
            $handover->handled_by = (int) $operator->id;
            $handover->handled_at = $now;
            $handover->save();

            // 原负责人继续跟进：assignee_id 不变，仅承接状态回退
            $consultation->assignment_status = AssignmentStatus::ACCEPTED->value;
            $consultation->version = (int) $consultation->version + 1;
            $consultation->updated_by = (int) $operator->id;
            $consultation->save();

            $this->timeline->record(
                $consultation,
                'HANDOVER',
                $consultation->status,
                $consultation->status,
                '拒绝承接会诊转交：'.$reason,
                $operator
            );

            return ['consultation' => $consultation, 'handover' => $handover, 'rejectedAt' => $now];
        });

        $consultation = $result['consultation'];
        $users = $this->names->users([$consultation->assignee_id]);

        Log::channel('business')->info('会诊转交已被拒绝', [
            'consultation_id' => $consultation->id,
            'handover_id' => $result['handover']->id,
            'reason' => $reason,
        ]);

        return [
            'consultationId' => (string) $consultation->id,
            'assignmentStatus' => AssignmentStatus::ACCEPTED->value,
            'assigneeId' => $consultation->assignee_id === null ? null : (string) $consultation->assignee_id,
            'assigneeName' => $users[(int) $consultation->assignee_id]->name ?? null,
            'handover' => [
                'id' => (string) $result['handover']->id,
                'status' => 'REJECTED',
                'rejectReason' => $reason,
                'rejectedAt' => $result['rejectedAt']->format('Y-m-d H:i:s'),
            ],
            'version' => (int) $consultation->version,
        ];
    }

    /**
     * 只能处理 PENDING 记录；同一条只能被处理一次。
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
}
