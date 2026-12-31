<?php

namespace App\Console;

use App\Services\Vehicle\DispatchTaskSyncService;
use App\Services\Vehicle\TerminalDeviceSyncService;
use App\Services\Vehicle\VehicleCameraSyncService;
use App\Support\Database\BlockedMigrator;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();

        // 落库应接单时限状态：列表/详情实时算，落库列供大屏与统计使用
        $schedule->command('consultation:sla-status')
            ->everyMinute()
            ->withoutOverlapping();

        // 收敛超时的会诊转交：置 EXPIRED 并把承接状态回退 ACCEPTED
        $schedule->command('consultation:handover-expire')
            ->everyMinute()
            ->withoutOverlapping();

        // 全量同步 SimHub 车辆台账（GET /internal/v1/vehicles，接口文档 §5.2，15 分钟）
        $schedule->command('simhub:sync-vehicles')
            ->everyFifteenMinutes()
            ->withoutOverlapping();

        /*
         * SimHub 同步编排（主系统调用模拟器接口文档 §8.1 / §1.3）。
         *
         * 统一 withoutOverlapping()；频率口径以 §1.3 接口级建议为准：
         * V-01 摄像头 5 分钟、C-04 终端 1 小时、T-02 派车单 30 秒。
         * §8.1 将 V-01/C-04 并入 15 分钟的 SyncSimhubVehicleJob——两处不一致，
         * 编排层定夺后如需合并只需调整此处（假设 A11）。
         *
         * 各服务内部已按车/按状态隔离降级（§7.2：单车失败其余继续，不告警升级）。
         * 用 call() 同步执行而非入队，避免联调环境无队列 worker 时任务空转。
         */
        $schedule->call(fn () => app(VehicleCameraSyncService::class)->syncAll())
            ->name('simhub-sync-cameras')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        $schedule->call(fn () => app(TerminalDeviceSyncService::class)->syncAllSafe())
            ->name('simhub-sync-terminal-devices')
            ->hourly()
            ->withoutOverlapping();

        $schedule->call(fn () => app(DispatchTaskSyncService::class)->syncUnfinished())
            ->name('simhub-sync-dispatch-tasks')
            ->everyThirtySeconds()
            ->withoutOverlapping();

        /*
         * 医疗质控规则定时执行（接口文档 06 §4.3）。
         *
         * 遍历启用规则逐条执行（run_type=SCHEDULED），命中时自动登记质控问题
         * （同一规则存在未关闭的触发问题会跳过，防重复）。
         * 与手动执行共用 RuleEngineService，保证试跑/手动/定时三者口径一致；
         * 单条规则失败不影响其余（engine 内部已落 FAILED 执行记录）。
         * 用 call() 同步执行而非入队，避免联调环境无队列 worker 时任务空转；
         * 显式入队场景（如单规则触发）仍可 dispatch ExecuteQualityRuleJob。
         */
        $schedule->call(function (): void {
            $engine = app(\App\Services\Quality\RuleEngineService::class);
            foreach (\App\Models\QualityRule::query()->where('enabled', 1)->pluck('id') as $ruleId) {
                try {
                    $engine->execute((int) $ruleId, null);
                } catch (\Throwable) {
                    // 单条规则异常已落 FAILED 执行记录，继续下一条
                }
            }
        })->name('quality-rules-execute')
            ->everyThirtyMinutes()
            ->withoutOverlapping();
    }

    /**
     * 入口层封锁：命令解析后、框架启动前就拒绝迁移/改库命令。
     *
     * 先于 bootstrap 生效，避免命令注册或数据库连接阶段出现任何副作用。
     */
    public function handle($input, $output = null)
    {
        $command = $input instanceof InputInterface ? $input->getFirstArgument() : null;

        if (ForbiddenCommand::matches($command)) {
            return $this->refuse($output, $command);
        }

        return parent::handle($input, $output);
    }

    /**
     * 命令层封锁：把已注册的迁移/改库命令全部替换成拒绝执行的替身。
     *
     * 覆盖 Artisan::call、tinker、测试代码等所有非 CLI 入口。
     */
    protected function getArtisan()
    {
        $artisan = parent::getArtisan();

        // 测试内存库例外：sqlite :memory: 上允许 RefreshDatabase 建表。
        if (ForbiddenCommand::allowsInMemoryTesting()) {
            return $artisan;
        }

        foreach (ForbiddenCommand::registeredNames($artisan) as $name) {
            $artisan->add(new BlockedCommand($name));
        }

        return $artisan;
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');

        // 服务层封锁：绕过命令层直接解析 migrator 也无法修改数据库。
        // 测试内存库例外：放行真实 Migrator，其余环境一律用封锁替身。
        $this->app->singleton('migrator', function ($app) {
            $dependencies = [
                $app['migration.repository'],
                $app['db'],
                $app['files'],
                $app['events'],
            ];

            if (ForbiddenCommand::allowsInMemoryTesting()) {
                return new Migrator(...$dependencies);
            }

            return new BlockedMigrator(...$dependencies);
        });
    }

    /**
     * 输出封锁提示并返回失败码。
     */
    private function refuse($output, ?string $command): int
    {
        $message = sprintf(
            '命令 [%s] 已被项目硬封锁：后端不得执行任何数据库迁移或改库操作，请将变更脚本交付用户执行。',
            $command ?? '(unknown)'
        );

        if ($output instanceof OutputInterface) {
            $output->writeln('<error>'.$message.'</error>');
        } else {
            fwrite(STDERR, $message.PHP_EOL);
        }

        return 1;
    }
}
