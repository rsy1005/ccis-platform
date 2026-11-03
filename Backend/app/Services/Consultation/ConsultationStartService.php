<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\ConsultationStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 开始会诊（接口文档 4.3.6）。
 *
 * ACCEPTED → IN_PROGRESS。
 * 只写业务状态与服务时间线；started_at / rtc_status 由会诊室在首次入会时写入，
 * 主系统重复写会覆盖，故本接口不碰这两个字段。
 */
class ConsultationStartService
{
    public function __construct(
        private readonly ConsultationTimelineWriter $timeline,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function start(int $id, ?int $version, User $operator): array
    {
        $consultation = DB::transaction(function () use ($id, $version, $operator): CstConsultation {
            $locked = CstConsultation::query()->lockForUpdate()->find($id);

            if ($locked === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            if ($locked->status !== ConsultationStatus::ACCEPTED->value) {
                throw new BusinessException(
                    '仅已接诊的会诊单可开始',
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

            $locked->status = ConsultationStatus::IN_PROGRESS->value;
            $locked->version = (int) $locked->version + 1;
            $locked->updated_by = (int) $operator->id;
            $locked->save();

            $this->timeline->record(
                $locked,
                'START',
                ConsultationStatus::ACCEPTED->value,
                ConsultationStatus::IN_PROGRESS->value,
                '开始会诊',
                $operator
            );

            return $locked;
        });

        Log::channel('business')->info('会诊已开始', [
            'consultation_id' => $consultation->id,
            'consult_no' => $consultation->consult_no,
        ]);

        return [
            'id' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'status' => $consultation->status,
            // started_at 由会诊室写入；主系统先调用本接口时可能为 null
            'startedAt' => optional($consultation->started_at)->format('Y-m-d H:i:s'),
            'rtcStatus' => $consultation->rtc_status,
            'version' => (int) $consultation->version,
            'updatedAt' => optional($consultation->updated_at)->format('Y-m-d H:i:s'),
        ];
    }
}
