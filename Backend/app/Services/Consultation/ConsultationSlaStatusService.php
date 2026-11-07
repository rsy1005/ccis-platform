<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\SlaStatus;
use App\Models\CstConsultation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 应接单时限状态落库（接口文档 4.3.1）。
 *
 * 展示口径实时计算（AssignmentPresenter），落库的 sla_status 供大屏与统计使用；
 * 统计里的 overdueCount 直接读该列 —— 定时任务不跑，统计就数不出超时单。
 *
 * 落库口径必须与展示口径一致：同一套 SlaStatus::fromWaiting，
 * 队列时限取队列当前值，已接单的会诊固定 NORMAL。
 */
class ConsultationSlaStatusService
{
    /**
     * 单批处理的会诊条数。
     */
    private const CHUNK_SIZE = 200;

    /**
     * 刷新待接单会诊的时限状态。
     *
     * @return int 实际发生变更的条数
     */
    public function refresh(): int
    {
        $updated = 0;

        CstConsultation::query()
            ->where('assignment_status', AssignmentStatus::PENDING->value)
            ->with('dutyQueue:id,confirm_limit_minutes')
            ->orderBy('id')
            ->chunkById(self::CHUNK_SIZE, function ($rows) use (&$updated): void {
                foreach ($rows as $row) {
                    if ($this->applyStatus($row)) {
                        $updated++;
                    }
                }
            });

        return $updated;
    }

    /**
     * 计算并落库单条会诊的时限状态；无变化返回 false。
     */
    private function applyStatus(CstConsultation $consultation): bool
    {
        $status = SlaStatus::fromWaiting(
            $this->waitingSeconds($consultation),
            $consultation->dutyQueue?->confirm_limit_minutes,
            false
        );

        if ($status->value === $consultation->sla_status) {
            return false;
        }

        // 走查询构造器更新：不改 updated_at —— 这是系统侧刷新，不是业务变更
        DB::table('cst_consultation')
            ->where('id', $consultation->id)
            ->update(['sla_status' => $status->value]);

        return true;
    }

    /**
     * 待接单时长：自建单起算到当前时刻（与 AssignmentPresenter 同口径）。
     */
    private function waitingSeconds(CstConsultation $consultation): int
    {
        if ($consultation->created_at === null) {
            return 0;
        }

        return max(0, (int) $consultation->created_at->diffInSeconds(Carbon::now(), false));
    }
}
