<?php

namespace App\Console\Commands;

use App\Services\Consultation\ConsultationSlaStatusService;
use Illuminate\Console\Command;

/**
 * 落库会诊应接单时限状态。
 *
 * 列表与详情的 slaStatus 是实时算的，落库列 sla_status 供大屏与统计使用；
 * 统计接口的 overdueCount 直接读该列，所以这个任务必须常驻。
 */
class ConsultationSlaStatusCommand extends Command
{
    protected $signature = 'consultation:sla-status';

    protected $description = '刷新待接单会诊的应接单时限状态（cst_consultation.sla_status）';

    public function handle(ConsultationSlaStatusService $service): int
    {
        $updated = $service->refresh();

        $this->info("已刷新 {$updated} 条会诊的应接单时限状态");

        return self::SUCCESS;
    }
}
