<?php

namespace App\Console\Commands;

use App\Enums\QueueName;
use App\Support\Cache\CacheKey;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Redis（Valkey）健康检查。
 *
 * 用法：
 *   php artisan redis:health
 *   php artisan redis:health --queue     # 附带各逻辑队列的积压情况
 *
 * 退出码：0 可用；1 连不上或读写不通。内存水位超阈值只提示、不改退出码，
 * 因为那属于扩容预警，不代表当下不可用。
 */
class RedisHealthCommand extends Command
{
    protected $signature = 'redis:health {--queue : 附带输出各逻辑队列的积压情况}';

    protected $description = '检查 Redis/Valkey 连通性、读写、内存水位与队列积压';

    public function handle(): int
    {
        try {
            $connection = Redis::connection();

            $startedAt = microtime(true);
            $connection->ping();
            $latency = (microtime(true) - $startedAt) * 1000;

            // PING 通不代表能写（只读副本、内存写满都会 PING 通），跑一次写读删
            $probe = CacheKey::make('health', 'probe');
            $connection->setex($probe, 10, '1');
            $probeValue = $connection->get($probe);
            $connection->del($probe);

            if ((string) $probeValue !== '1') {
                $this->error('Redis 可连接但读写异常：探针写入后读不回来');

                return self::FAILURE;
            }

            $info = $connection->info();
        } catch (Throwable $e) {
            $this->error('Redis 不可用：'.$e->getMessage());

            return self::FAILURE;
        }

        $server = $info['Server'] ?? [];
        $memory = $info['Memory'] ?? [];
        $clients = $info['Clients'] ?? [];
        $persistence = $info['Persistence'] ?? [];
        $stats = $info['Stats'] ?? [];

        $this->line('连接：正常（'.round($latency, 1).' ms，PING + 写读删通过）');
        $this->line('版本：'.($server['valkey_version'] ?? $server['redis_version'] ?? '未知'));
        $this->line('客户端连接数：'.($clients['connected_clients'] ?? '未知'));

        $this->reportMemory($memory);
        $this->reportPersistence($persistence);
        $this->reportHitRate($stats);

        if ($this->option('queue')) {
            $this->newLine();
            $this->reportQueues($connection);
        }

        return self::SUCCESS;
    }

    /**
     * 内存水位：达 maxmemory 80% 预警。noeviction 下写满会直接报错，
     * 队列与锁数据不能被逐出，只能靠 TTL 和提前扩容。
     */
    private function reportMemory(array $memory): void
    {
        $used = (int) ($memory['used_memory'] ?? 0);
        $max = (int) ($memory['maxmemory'] ?? 0);
        $policy = $memory['maxmemory_policy'] ?? '未知';

        $this->line(sprintf(
            '内存：%s / %s，淘汰策略 %s',
            $memory['used_memory_human'] ?? '未知',
            $max > 0 ? ($memory['maxmemory_human'] ?? '未知') : '未设上限',
            $policy
        ));

        if ($policy !== 'noeviction') {
            $this->warn('淘汰策略不是 noeviction：队列任务与并发锁可能被逐出，请核对 valkey.conf');
        }

        if ($max > 0 && $used >= $max * 0.8) {
            $this->warn(sprintf('内存已达上限的 %d%%，按 noeviction 策略后续写入会失败', (int) ($used / $max * 100)));
        }
    }

    private function reportPersistence(array $persistence): void
    {
        $aof = ($persistence['aof_enabled'] ?? '0') === '1';

        $this->line('持久化：AOF '.($aof ? '已开启' : '未开启'));

        if (! $aof) {
            $this->warn('AOF 未开启：重启会丢队列任务，请核对 valkey.conf 的 appendonly');
        }
    }

    private function reportHitRate(array $stats): void
    {
        $hits = (int) ($stats['keyspace_hits'] ?? 0);
        $misses = (int) ($stats['keyspace_misses'] ?? 0);

        if ($hits + $misses === 0) {
            return;
        }

        $this->line(sprintf(
            '命中率：%s%%（命中 %d / 未命中 %d）',
            round($hits / ($hits + $misses) * 100, 1),
            $hits,
            $misses
        ));
    }

    /**
     * 各逻辑队列积压：等待 / 延迟 / 处理中。
     */
    private function reportQueues($connection): void
    {
        $rows = [];

        foreach (QueueName::cases() as $queue) {
            $key = 'queues:'.$queue->value;

            $rows[] = [
                $queue->value,
                (int) $connection->llen($key),
                (int) $connection->zcard($key.':delayed'),
                (int) $connection->zcard($key.':reserved'),
            ];
        }

        $this->table(['队列', '等待', '延迟', '处理中'], $rows);
    }
}
