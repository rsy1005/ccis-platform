<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Models\CstConsultation;
use App\Models\CstConsultationHandover;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 转交超时补偿（接口文档 4.3.21 / 4.3.22）。
 *
 * 待确认时限（30 分钟）内无人处理时：转交记录置 EXPIRED、会诊承接状态回退 ACCEPTED
 * （负责人不变，原负责人继续跟进）、写 biz_timeline 留痕。
 *
 * 不做补偿的代价：记录卡在 PENDING → 会诊卡在 TRANSFERRING →
 * 再次发起转交被 40009 挡下、部分唯一索引 uk_cst_handover_pending 也物理阻断插入，
 * 该会诊永远无法再次转交。
 *
 * 两条触发路径共用本服务，留痕口径一致：
 *   1. 定时任务批量扫描（主路径）；
 *   2. 4.3.21 发起转交 / 4.3.22 接受转交前就地收敛（兜底：定时任务还没跑到也能解锁）。
 *
 * 版本号说明：补偿是系统侧动作，**不递增** version —— 否则发起方手里的旧版本
 * 会直接被判 30008，必须先刷新再重试。
 */
class ConsultationHandoverExpireService
{
    /**
     * 单次批量处理的条数上限，避免一次锁太多行。
     */
    private const BATCH_LIMIT = 200;

    public function __construct(private readonly ConsultationTimelineWriter $timeline) {}

    /**
     * 扫描并收敛全部超时未处理的转交记录（定时任务入口，每条独立事务）。
     */
    public function expireOverdue(): int
    {
        $handoverIds = CstConsultationHandover::query()
            ->where('status', 'PENDING')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', Carbon::now())
            ->orderBy('id')
            ->limit(self::BATCH_LIMIT)
            ->pluck('id');

        $count = 0;

        foreach ($handoverIds as $handoverId) {
            $expired = DB::transaction(fn (): bool => $this->expireOne((int) $handoverId));

            if ($expired) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * 收敛某会诊下已超时的待确认转交记录（就地补偿入口，在当前事务内执行）。
     *
     * @return int 收敛条数
     */
    public function expireForConsultation(CstConsultation $consultation): int
    {
        $handovers = CstConsultationHandover::query()
            ->where('consultation_id', $consultation->id)
            ->where('status', 'PENDING')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', Carbon::now())
            ->get();

        $count = 0;

        foreach ($handovers as $handover) {
            if ($this->converge($handover, $consultation)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * 收敛单条转交记录（独立事务）。已处理或未超时返回 false。
     */
    public function expireOne(int $handoverId): bool
    {
        return DB::transaction(function () use ($handoverId): bool {
            $handover = CstConsultationHandover::query()->lockForUpdate()->find($handoverId);

            if ($handover === null || $handover->status !== 'PENDING') {
                return false;
            }

            if ($handover->expires_at === null || ! $handover->expires_at->isPast()) {
                return false;
            }

            $consultation = CstConsultation::query()->lockForUpdate()->find($handover->consultation_id);

            return $this->converge($handover, $consultation);
        });
    }

    /**
     * 收敛动作：记录置 EXPIRED，会诊承接状态回退 ACCEPTED，写时间线。
     *
     * @param  CstConsultation|null  $consultation  已锁定的会诊单，为 null 时只改记录
     */
    private function converge(CstConsultationHandover $handover, ?CstConsultation $consultation): bool
    {
        $handover->status = 'EXPIRED';
        $handover->handled_at = Carbon::now();
        $handover->save();

        if ($consultation === null) {
            return true;
        }

        if ($consultation->assignment_status !== AssignmentStatus::TRANSFERRING->value) {
            return true;
        }

        // 负责人不变，只把承接状态从「转交待确认」退回「已接单」
        $consultation->assignment_status = AssignmentStatus::ACCEPTED->value;
        $consultation->save();

        $this->timeline->record(
            $consultation,
            'HANDOVER',
            $consultation->status,
            $consultation->status,
            '转交超时未处理，转交记录置为已过期，负责人不变',
            null
        );

        return true;
    }
}
