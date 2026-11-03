<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\ConsultationStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstOpinion;
use App\Models\User;
use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 结束会诊（接口文档 4.3.7）。
 *
 * IN_PROGRESS → FINISHED。
 *
 * 主系统只写业务字段：status、conclusion、conclusion_at、version 与服务时间线；
 * finished_at / room_closed_at / room_status / rtc_status 与参会人离线由会诊室写，
 * 主系统只回读。结束房间的 HTTP 调用在事务之外（手册四.2：事务内禁止 HTTP），
 * 失败只记 rtc_sync_status=2，不回滚业务。
 */
class ConsultationFinishService
{
    public function __construct(
        private readonly RoomClientInterface $roomClient,
        private readonly ConsultationTimelineWriter $timeline,
    ) {}

    /**
     * @return array{data: array<string, mixed>, msg: string}
     */
    public function finish(int $id, ?string $conclusion, ?int $version, User $operator): array
    {
        $result = DB::transaction(function () use ($id, $conclusion, $version, $operator): array {
            $locked = CstConsultation::query()->lockForUpdate()->find($id);

            if ($locked === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            // 已结束：幂等返回当前结果，不重复写库、不重复写意见明细
            if ($locked->status === ConsultationStatus::FINISHED->value) {
                return ['consultation' => $locked, 'alreadyFinished' => true];
            }

            if ($locked->status === ConsultationStatus::CANCELLED->value) {
                throw new BusinessException(
                    '会诊已取消，不能结束',
                    ResponseCode::BUSINESS_STATE_FORBIDDEN,
                    null,
                    409
                );
            }

            if ($locked->status !== ConsultationStatus::IN_PROGRESS->value) {
                throw new BusinessException(
                    '仅进行中的会诊单可结束',
                    ResponseCode::BUSINESS_STATE_FORBIDDEN,
                    null,
                    409
                );
            }

            if ($version !== null && $version !== (int) $locked->version) {
                throw new BusinessException(
                    '数据已被他人修改，请刷新后重试',
                    ResponseCode::DATA_VERSION_CONFLICT,
                    null,
                    409
                );
            }

            $locked->status = ConsultationStatus::FINISHED->value;

            if ($conclusion !== null) {
                $locked->conclusion = $conclusion;
                $locked->conclusion_at = Carbon::now();
            }

            $locked->version = (int) $locked->version + 1;
            $locked->updated_by = (int) $operator->id;
            $locked->save();

            if ($conclusion !== null) {
                $this->appendOpinion($locked, $conclusion, $operator);
            }

            $this->timeline->record(
                $locked,
                'COMPLETE',
                ConsultationStatus::IN_PROGRESS->value,
                ConsultationStatus::FINISHED->value,
                $conclusion ?? '结束会诊',
                $operator
            );

            return ['consultation' => $locked, 'alreadyFinished' => false];
        });

        $consultation = $result['consultation'];

        // 幂等分支（此前已结束）不再重复结束房间，避免重复调用会诊室
        if (! $result['alreadyFinished']) {
            $this->closeRoom($consultation);
        }

        $consultation->refresh();

        Log::channel('business')->info('会诊已结束', [
            'consultation_id' => $consultation->id,
            'consult_no' => $consultation->consult_no,
            'rtc_sync_status' => $consultation->rtc_sync_status,
            'already_finished' => $result['alreadyFinished'],
        ]);

        return [
            'data' => $this->payload($consultation),
            'msg' => $result['alreadyFinished'] ? '会诊已结束' : '结束成功',
        ];
    }

    /**
     * 追加一条会诊意见明细（意见正文即结束时的会诊意见快照）。
     */
    private function appendOpinion(CstConsultation $consultation, string $content, User $operator): void
    {
        CstOpinion::query()->create([
            'consultation_id' => $consultation->id,
            'content' => $content,
            'recorder_id' => (int) $operator->id,
            'recorder_name' => $operator->name,
            'recorded_at' => Carbon::now(),
        ]);
    }

    /**
     * 结束会诊室房间。
     *
     * 失败只记 rtc_sync_status=2 待重试，不回滚业务状态。
     */
    private function closeRoom(CstConsultation $consultation): void
    {
        $sessionId = $consultation->rtc_session_id;

        if ($sessionId === null || $sessionId === '') {
            return;
        }

        $result = $this->roomClient->deleteRoom($sessionId);

        if (($result['ok'] ?? false) === true) {
            return;
        }

        $consultation->forceFill(['rtc_sync_status' => 2])->save();

        Log::channel('business')->warning('会诊结束但音视频房间未关闭，待重试', [
            'consultation_id' => $consultation->id,
            'session_id' => $sessionId,
            'reason' => $result['error'] ?? null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CstConsultation $consultation): array
    {
        return [
            'id' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'status' => $consultation->status,
            // finished_at 由会诊室结束房间时写入；房间未关闭成功时为 null
            'finishedAt' => optional($consultation->finished_at)->format('Y-m-d H:i:s'),
            'conclusion' => $consultation->conclusion,
            'rtcSyncStatus' => (int) $consultation->rtc_sync_status,
            'version' => (int) $consultation->version,
            'updatedAt' => optional($consultation->updated_at)->format('Y-m-d H:i:s'),
        ];
    }
}
