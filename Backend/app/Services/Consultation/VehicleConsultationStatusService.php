<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstParticipant;
use App\Models\EmsAmbulance;

/**
 * 车辆会诊状态查询（接口文档 4.3.20）。
 *
 * 按车辆查最近一次未结束的会诊，只读本地会诊与参与人状态，
 * 不每次调会诊室；无进行中会诊返回未连接默认态。
 */
class VehicleConsultationStatusService
{
    private const RTC_DEFAULT = 'NOT_CONNECTED';

    public function __construct(
        private readonly ConsultationParticipantPresenter $participantPresenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function show(int $vehicleId): array
    {
        $vehicle = EmsAmbulance::query()->find($vehicleId);

        if ($vehicle === null) {
            throw new BusinessException('车辆不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $consultation = CstConsultation::query()
            ->open()
            ->where('vehicle_id', $vehicleId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        $base = [
            'vehicleId' => (string) $vehicle->id,
            'vehicleCode' => $vehicle->vehicle_code,
        ];

        if ($consultation === null) {
            return $base + [
                'consultationId' => null,
                'consultNo' => null,
                'mediaMode' => null,
                'rtcStatus' => self::RTC_DEFAULT,
                'participants' => null,
            ];
        }

        return $base + [
            'consultationId' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'mediaMode' => $consultation->media_mode,
            'rtcStatus' => $consultation->rtc_status ?? self::RTC_DEFAULT,
            'participants' => $this->participants($consultation),
        ];
    }

    /**
     * 会诊参与人：只返回接诊 / 参与方（role 2、3），申请人不在本接口展示。
     *
     * @return array<int, array<string, mixed>>
     */
    private function participants(CstConsultation $consultation): array
    {
        return CstParticipant::query()
            ->where('consultation_id', $consultation->id)
            ->whereIn('role', [2, 3])
            ->orderBy('role')
            ->orderBy('id')
            ->get(['id', 'user_id', 'name', 'role', 'role_name', 'online'])
            ->map(fn (CstParticipant $participant) => [
                'userId' => $participant->user_id === null ? null : (string) $participant->user_id,
                'name' => $participant->name,
                'role' => (int) $participant->role,
                'roleName' => $this->participantPresenter->roleName(
                    (int) $participant->role,
                    $participant->role_name
                ),
                'online' => (bool) $participant->online,
            ])
            ->all();
    }
}
