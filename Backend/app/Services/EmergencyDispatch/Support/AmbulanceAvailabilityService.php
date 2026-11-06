<?php

namespace App\Services\EmergencyDispatch\Support;

use App\Enums\Ems\AmbulanceStatus;
use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsAmbulance;
use App\Models\EmsDispatchTask;

/**
 * 救护车可用性校验。
 *
 * 派车必须同时满足：车辆在线、状态待命、无进行中任务。
 * 服务内部统一加悲观锁，避免两路调度同时抢到同一辆车。
 */
class AmbulanceAvailabilityService
{
    /**
     * 指派指定车辆前校验可用性（调度任务创建使用）。
     */
    public function assertAssignable(int|string $ambulanceId): EmsAmbulance
    {
        $ambulance = EmsAmbulance::query()
            ->lockForUpdate()
            ->find($ambulanceId);

        if ($ambulance === null) {
            throw new BusinessException('救护车不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if (! $ambulance->online || $ambulance->status !== AmbulanceStatus::STANDBY->value) {
            throw new BusinessException(
                '救护车不在线或非待命状态',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if (in_array((string) $ambulance->id, $this->occupiedAmbulanceIds(), true)) {
            throw new BusinessException(
                '救护车已有进行中任务',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        return $ambulance;
    }

    /**
     * 自动挑选一辆可用救护车（一键出警使用）。
     */
    public function findForDispatch(): EmsAmbulance
    {
        $ambulance = EmsAmbulance::query()
            ->where('online', true)
            ->where('status', AmbulanceStatus::STANDBY->value)
            ->whereNotIn('id', $this->occupiedAmbulanceIds())
            ->orderByDesc('last_located_at')
            ->lockForUpdate()
            ->first();

        if ($ambulance === null) {
            throw new BusinessException('暂无可用救护车', ResponseCode::BUSINESS_STATE_FORBIDDEN, null, 409);
        }

        return $ambulance;
    }

    /**
     * 当前可用车辆数（实时调度大屏 KPI 使用）。
     */
    public function availableCount(): int
    {
        return EmsAmbulance::query()
            ->where('online', true)
            ->where('status', AmbulanceStatus::STANDBY->value)
            ->whereNotIn('id', $this->occupiedAmbulanceIds())
            ->count();
    }

    /**
     * 已被进行中任务占用的车辆 ID（供下拉过滤与派车校验复用）。
     *
     * @return array<int, string>
     */
    public function occupiedAmbulanceIds(): array
    {
        return EmsDispatchTask::query()
            ->whereIn('status', DispatchTaskStatus::activeValues())
            ->whereNotNull('ambulance_id')
            ->pluck('ambulance_id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }
}
