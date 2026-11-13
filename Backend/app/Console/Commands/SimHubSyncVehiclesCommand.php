<?php

namespace App\Console\Commands;

use App\Services\Vehicle\SimHubVehicleSyncService;
use Illuminate\Console\Command;

/**
 * 全量同步 SimHub 车辆台账（GET /internal/v1/vehicles，接口文档 §5.2）。
 *
 * 仅注册调度、不执行数据库迁移；本次也未运行。
 */
class SimHubSyncVehiclesCommand extends Command
{
    protected $signature = 'simhub:sync-vehicles';

    protected $description = '全量同步 SimHub 车辆台账到 ems_ambulance（§5.2）';

    public function handle(SimHubVehicleSyncService $service): int
    {
        $stats = $service->sync();

        $this->info(sprintf(
            '同步完成：共 %d 辆，新建 %d，更新 %d，失败 %d',
            $stats['total'],
            $stats['created'],
            $stats['updated'],
            $stats['failed'],
        ));

        return self::SUCCESS;
    }
}