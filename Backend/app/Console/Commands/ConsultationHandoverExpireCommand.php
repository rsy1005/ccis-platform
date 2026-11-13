<?php

namespace App\Console\Commands;

use App\Services\Consultation\ConsultationHandoverExpireService;
use Illuminate\Console\Command;

/**
 * 收敛已超时的会诊转交记录。
 *
 * 待确认时限（30 分钟）内没人处理时：记录置 EXPIRED、会诊承接状态回退 ACCEPTED、
 * 写时间线留痕。不做这一步，被卡住的会诊永远无法再次发起转交。
 */
class ConsultationHandoverExpireCommand extends Command
{
    protected $signature = 'consultation:handover-expire';

    protected $description = '收敛已超时的会诊转交记录（置 EXPIRED 并回退承接状态）';

    public function handle(ConsultationHandoverExpireService $service): int
    {
        $count = $service->expireOverdue();

        $this->info("已收敛 {$count} 条超时的会诊转交记录");

        return self::SUCCESS;
    }
}
