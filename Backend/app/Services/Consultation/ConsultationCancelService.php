<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\ConsultationStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstParticipant;
use App\Models\SysDutyQueue;
use App\Models\User;
use App\Services\Audit\OperationLogService;
use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 取消会诊（接口文档 4.3.8）。
 *
 * 仅未开始的会诊（WAITING / ACCEPTED）可取消：先调会诊室结束房间，
 * 再在事务内软删本地会诊单并级联软删参与人。会诊室按 consult_no 且
 * deleted_at IS NULL 查单，因此顺序不能反过来。
 *
 * 结束房间失败不阻断取消（与 4.3.7 结束会诊同口径）：只置
 * rtc_sync_status=2 待补偿，业务仍取消，避免音视频故障卡住急救流程。
 * 重复取消幂等返回当前结果，不重复调会诊室。
 */
class ConsultationCancelService
{
    public function __construct(
        private readonly RoomClientInterface $roomClient,
        private readonly ConsultationTimelineWriter $timeline,
        private readonly OperationLogService $audit,
    ) {}

    /**
     * @return array{data: array<string, mixed>, msg: string}
     */
    public function cancel(int $id, User $operator): array
    {
        $existing = CstConsultation::withTrashed()->find($id);

        if ($existing === null) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        // 已软删或已取消：幂等返回，不再调会诊室
        if ($existing->trashed() || $existing->status === ConsultationStatus::CANCELLED->value) {
            return ['data' => $this->payload($existing), 'msg' => '会诊已取消'];
        }

        $this->assertCancellable($existing);

        // 先结束房间（HTTP 在事务外），失败只标记待重试
        $roomClosed = $this->closeRoom($existing);

        $result = DB::transaction(function () use ($id, $operator, $roomClosed): array {
            $locked = CstConsultation::withTrashed()->lockForUpdate()->find($id);

            if ($locked === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            if ($locked->trashed() || $locked->status === ConsultationStatus::CANCELLED->value) {
                return ['consultation' => $locked, 'cancelled' => false];
            }

            $this->assertCancellable($locked);

            return [
                'consultation' => $this->applyCancel($locked, $operator, $roomClosed),
                'cancelled' => true,
            ];
        });

        $consultation = $result['consultation'];

        if ($result['cancelled']) {
            $this->audit->record('consultation', 'cancel', [
                'id' => (string) $consultation->id,
                'consultNo' => $consultation->consult_no,
                'status' => ConsultationStatus::CANCELLED->value,
            ]);

            Log::channel('business')->info('会诊已取消', [
                'consultation_id' => $consultation->id,
                'consult_no' => $consultation->consult_no,
            ]);
        }

        return [
            'data' => $this->payload($consultation),
            'msg' => $result['cancelled'] ? '取消成功' : '会诊已取消',
        ];
    }

    /**
     * 只有未开始的会诊可取消；已开始 / 已结束 409。
     */
    private function assertCancellable(CstConsultation $consultation): void
    {
        if ($consultation->status === ConsultationStatus::IN_PROGRESS->value) {
            throw new BusinessException('会诊已开始，不能取消', ResponseCode::BUSINESS_STATE_FORBIDDEN, null, 409);
        }

        if ($consultation->status === ConsultationStatus::FINISHED->value) {
            throw new BusinessException('会诊已结束，不能取消', ResponseCode::BUSINESS_STATE_FORBIDDEN, null, 409);
        }
    }

    /**
     * 事务内落库：状态、版本、降级标记、级联软删参与人、软删会诊单、写时间线。
     */
    private function applyCancel(CstConsultation $consultation, User $operator, bool $roomClosed): CstConsultation
    {
        $fromStatus = $consultation->status;

        $consultation->status = ConsultationStatus::CANCELLED->value;

        if (! $roomClosed) {
            $consultation->rtc_sync_status = 2;
        }

        $consultation->version = (int) $consultation->version + 1;
        $consultation->updated_by = (int) $operator->id;
        $consultation->save();

        CstParticipant::query()->where('consultation_id', $consultation->id)->delete();

        $this->timeline->record(
            $consultation,
            'CANCEL',
            $fromStatus,
            ConsultationStatus::CANCELLED->value,
            '取消会诊',
            $operator
        );

        $consultation->delete();

        return $consultation;
    }

    /**
     * 结束会诊室房间；房间号为空视为无需结束，返回 true。
     *
     * 失败时记 warning 日志并返回 false，由调用方置 rtc_sync_status=2。
     */
    private function closeRoom(CstConsultation $consultation): bool
    {
        $sessionId = $consultation->rtc_session_id;

        if ($sessionId === null || $sessionId === '') {
            return true;
        }

        $result = $this->roomClient->deleteRoom($sessionId);

        if (($result['ok'] ?? false) === true) {
            return true;
        }

        Log::channel('business')->warning('取消会诊但音视频房间未关闭，待重试', [
            'consultation_id' => $consultation->id,
            'session_id' => $sessionId,
            'reason' => $result['error'] ?? null,
        ]);

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CstConsultation $consultation): array
    {
        return [
            'id' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'status' => ConsultationStatus::CANCELLED->value,
            // 取消时间取软删时间；幂等分支读既有 deleted_at
            'cancelledAt' => optional($consultation->deleted_at)->format('Y-m-d H:i:s'),
            'version' => (int) $consultation->version,
            'updatedAt' => optional($consultation->updated_at)->format('Y-m-d H:i:s'),
        ];
    }
}
